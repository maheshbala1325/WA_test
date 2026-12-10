<?php

namespace Webkul\Admin\Http\Controllers\Lead;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Activity\Repositories\FileRepository;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Resources\ActivityResource;
use Webkul\Email\Repositories\AttachmentRepository;
use Webkul\Email\Repositories\EmailRepository;
use Webkul\WhatsApp\Services\WhatsAppMediaService;

class ActivityController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected ActivityRepository $activityRepository,
        protected EmailRepository $emailRepository,
        protected AttachmentRepository $attachmentRepository
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function index($id)
    {
        $lead = DB::table('leads')->where('id', $id)->first();

        // 1. Direct activities for this lead
        $activities = $this->activityRepository
            ->leftJoin('lead_activities', 'activities.id', '=', 'lead_activities.activity_id')
            ->where('lead_activities.lead_id', $id)
            ->select('activities.*')
            ->get();

        $wonStageIds = DB::table('lead_pipeline_stages')->where('code', 'won')->pluck('id')->toArray();
        $lostStageIds = DB::table('lead_pipeline_stages')->where('code', 'lost')->pluck('id')->toArray();
        $closedStageIds = array_map('intval', array_merge($wonStageIds, $lostStageIds));
        $isLeadClosed = $lead && (in_array((int) $lead->lead_pipeline_stage_id, $closedStageIds, true) || ! empty($lead->closed_at));

        return ActivityResource::collection($this->concatActivities($id, $activities, $lead?->person_id, $isLeadClosed));
    }

    /**
     * Store and concatenate email and WhatsApp messages as activities.
     */
    public function concatActivities($leadId, $activities, $personId = null, $isLeadClosed = false)
    {
        $emailsQuery = DB::table('emails as child')
            ->select('child.*')
            ->join('emails as parent', 'child.parent_id', '=', 'parent.id')
            ->where('parent.lead_id', $leadId)
            ->union(DB::table('emails')->where('lead_id', $leadId));

        if ($personId) {
            $otherLeadIds = DB::table('leads')
                ->where('person_id', $personId)
                ->where('id', '!=', $leadId)
                ->pluck('id')
                ->toArray();
            if (! empty($otherLeadIds)) {
                $emailsQuery = $emailsQuery->union(DB::table('emails')->whereIn('lead_id', $otherLeadIds));
            }
        }

        $emails = $emailsQuery->get();

        $emailActivities = $emails->map(function ($email) use ($leadId) {
            $isPastLead = ($email->lead_id && (int) $email->lead_id !== (int) $leadId);
            $dealTag = $isPastLead ? " [📁 Lead #{$email->lead_id}]" : '';

            $folders = is_string($email->folders) ? (json_decode($email->folders, true) ?: [$email->folders]) : ($email->folders ?? ['inbox']);
            $isInbound = (
                in_array('inbox', (array) $folders, true) ||
                in_array($email->user_type, ['lead', 'person', 'customer'], true) ||
                ! in_array($email->user_type, ['admin', 'user'], true)
            );

            $fromData = is_string($email->from) ? json_decode($email->from, true) : $email->from;
            $sender = 'Customer';
            if ($email->name) {
                $sender = $email->name;
            } elseif (is_array($fromData) && ! empty($fromData[0])) {
                $firstFrom = $fromData[0];
                $sender = is_array($firstFrom) ? ($firstFrom['name'] ?? $firstFrom['value'] ?? 'Customer') : (string) $firstFrom;
            } elseif (is_string($fromData) && ! empty($fromData)) {
                $sender = $fromData;
            }

            $emailUser = $isInbound
                ? (object) [
                    'id' => null,
                    'name' => 'Customer ('.strip_tags((string) $sender).')',
                    'email' => null,
                    'image' => null,
                    'created_at' => null,
                    'updated_at' => null,
                ]
                : auth()->guard('user')->user();

            return (object) [
                'id' => $email->id,
                'parent_id' => $email->parent_id,
                'title' => ($email->subject ?: 'Email').$dealTag,
                'type' => 'email',
                'is_done' => 1,
                'is_past_lead' => false,
                'comment' => $email->reply,
                'schedule_from' => null,
                'schedule_to' => null,
                'user' => $emailUser,
                'participants' => [],
                'location' => null,
                'additional' => [
                    'direction' => $isInbound ? 'inbound' : 'outbound',
                    'folders' => $folders,
                    'from' => is_string($email->from) ? (json_decode($email->from) ?: [['value' => $email->from, 'name' => $email->name ?? '']]) : ($email->from ?? []),
                    'to' => is_string($email->reply_to) ? (json_decode($email->reply_to) ?: [['value' => $email->reply_to]]) : ($email->reply_to ?? []),
                    'cc' => is_string($email->cc) ? (json_decode($email->cc) ?: []) : ($email->cc ?? []),
                    'bcc' => is_string($email->bcc) ? (json_decode($email->bcc) ?: []) : ($email->bcc ?? []),
                ],
                'files' => $this->attachmentRepository->findWhere(['email_id' => $email->id])->map(function ($attachment) {
                    return (object) [
                        'id' => $attachment->id,
                        'name' => $attachment->name,
                        'path' => $attachment->path,
                        'url' => $attachment->url,
                        'created_at' => $attachment->created_at,
                        'updated_at' => $attachment->updated_at,
                    ];
                }),
                'created_at' => $email->created_at,
                'updated_at' => $email->updated_at,
            ];
        });

        // Lookup any media_url for WhatsApp messages of this lead or person
        $waMediaMap = DB::table('whatsapp_messages')
            ->where(function ($q) use ($leadId, $personId) {
                $q->where('lead_id', $leadId);
                if ($personId) {
                    $q->orWhere('person_id', $personId);
                }
            })
            ->whereNotNull('media_url')
            ->pluck('media_url', 'wa_message_id')
            ->toArray();

        // Enrich existing WhatsApp activities that don't have files
        foreach ($activities as $act) {
            $hasFiles = ! empty($act->files) && (method_exists($act->files, 'isNotEmpty') ? $act->files->isNotEmpty() : count($act->files) > 0);
            if (! $hasFiles) {
                $decoded = is_string($act->additional) ? json_decode($act->additional, true) : (array) $act->additional;
                $waId = $decoded['wa_message_id'] ?? null;
                if ($waId && ! empty($waMediaMap[$waId])) {
                    $mediaUrl = $waMediaMap[$waId];
                    $mediaService = app(WhatsAppMediaService::class);
                    $resolvedUrl = $mediaService->resolveMediaUrl($mediaUrl);
                    $fileName = basename(parse_url($mediaUrl, PHP_URL_PATH) ?: 'attachment');
                    $isExternal = filter_var($mediaUrl, FILTER_VALIDATE_URL)
                        && ! str_contains($mediaUrl, 's3')
                        && ! (config('filesystems.disks.s3.endpoint') && str_contains($mediaUrl, (string) parse_url(config('filesystems.disks.s3.endpoint'), PHP_URL_HOST)));
                    $filePath = $isExternal ? $mediaUrl : ($mediaService->getRelativePath($mediaUrl) ?: $mediaUrl);

                    $fileRecord = app(FileRepository::class)->findOneWhere(['activity_id' => $act->id])
                        ?? app(FileRepository::class)->create([
                            'name' => $fileName,
                            'path' => $filePath,
                            'activity_id' => $act->id,
                        ]);

                    $act->files = collect([
                        (object) [
                            'id' => $fileRecord->id,
                            'name' => $fileName,
                            'path' => $mediaUrl,
                            'url' => $resolvedUrl ?: $mediaUrl,
                            'created_at' => $act->created_at,
                            'updated_at' => $act->updated_at,
                        ],
                    ]);
                }
            }
        }

        // Fetch WhatsApp messages for this lead or person
        $waMessagesQuery = DB::table('whatsapp_messages')->where(function ($q) use ($leadId, $personId) {
            $q->where('lead_id', $leadId);
            if ($personId) {
                $q->orWhere('person_id', $personId);
            }
        });

        $waMessages = $waMessagesQuery->get();

        $existingWaIds = $activities->pluck('additional')->map(function ($add) {
            $decoded = is_string($add) ? json_decode($add, true) : (array) $add;

            return $decoded['wa_message_id'] ?? null;
        })->filter()->toArray();

        $waActivities = $waMessages->filter(function ($wa) use ($existingWaIds) {
            return ! in_array($wa->wa_message_id, $existingWaIds);
        })->map(function ($wa) use ($leadId) {
            $sender = $wa->direction === 'inbound' ? "+{$wa->from_number}" : 'Agent';
            $dirTitle = $wa->direction === 'inbound' ? '💬 Inbound WhatsApp Message' : '📤 Outbound WhatsApp Message';
            $dealTag = ($wa->lead_id && (int) $wa->lead_id !== (int) $leadId) ? " [📁 Lead #{$wa->lead_id}]" : '';
            $snippet = mb_strimwidth((string) ($wa->body ?: ($wa->type.' attachment')), 0, 80, '...');

            $files = collect([]);
            if (! empty($wa->media_url)) {
                $resolvedUrl = app(WhatsAppMediaService::class)->resolveMediaUrl($wa->media_url);
                $fileName = basename(parse_url($wa->media_url, PHP_URL_PATH) ?: 'attachment');
                $files = collect([
                    (object) [
                        'id' => null,
                        'name' => $fileName,
                        'path' => $wa->media_url,
                        'url' => $resolvedUrl ?: $wa->media_url,
                        'created_at' => $wa->created_at ?: $wa->sent_at,
                        'updated_at' => $wa->updated_at ?: $wa->sent_at,
                    ],
                ]);
            }

            return (object) [
                'id' => 'wa_'.$wa->id,
                'parent_id' => null,
                'title' => "{$dirTitle}: {$snippet}{$dealTag}",
                'type' => 'note',
                'is_done' => 1,
                'comment' => "<strong>{$dirTitle} ({$sender}){$dealTag}:</strong><br>".nl2br(e($wa->body ?: "[{$wa->type}]")),
                'schedule_from' => null,
                'schedule_to' => null,
                'user' => $wa->direction === 'outbound'
                    ? auth()->guard('user')->user()
                    : (object) [
                        'id' => null,
                        'name' => 'Customer (+'.ltrim((string) $wa->from_number, '+').')',
                        'email' => null,
                        'image' => null,
                        'created_at' => null,
                        'updated_at' => null,
                    ],
                'participants' => [],
                'location' => null,
                'additional' => [
                    'wa_message_id' => $wa->wa_message_id,
                    'direction' => $wa->direction,
                    'from' => $wa->from_number,
                    'to' => $wa->to_number,
                ],
                'files' => $files,
                'created_at' => $wa->created_at ?: $wa->sent_at,
                'updated_at' => $wa->updated_at ?: $wa->sent_at,
            ];
        });

        return $activities->concat($emailActivities)->concat($waActivities)->sortByDesc('created_at')->values();
    }
}
