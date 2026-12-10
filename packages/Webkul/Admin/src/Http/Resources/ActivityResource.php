<?php

namespace Webkul\Admin\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\User\Models\Group;
use Webkul\User\Models\User;

class ActivityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request
     * @return array
     */
    public function toArray($request)
    {
        $additional = is_array($this->resource->additional)
            ? $this->resource->additional
            : (is_object($this->resource->additional)
                ? (array) $this->resource->additional
                : ($this->resource->additional ? json_decode((string) $this->resource->additional, true) : null));

        $title = $this->title;

        if ($this->type === 'system') {
            if (is_string($title)) {
                $title = str_replace(
                    ['Updated assigned_at', 'updated assigned_at', 'assigned_at'],
                    ['Updated Assigned At', 'Updated Assigned At', 'Assigned At'],
                    $title
                );
            }

            if (is_array($additional)) {
                $isBranchActivity = false;
                if (is_string($title) && stripos($title, 'Branch') !== false) {
                    $isBranchActivity = true;
                } elseif (isset($additional['attribute']) && is_string($additional['attribute']) && stripos($additional['attribute'], 'Branch') !== false) {
                    $isBranchActivity = true;
                }

                if ($isBranchActivity) {
                    $resolveBranchLabel = function ($entry) {
                        if (! is_array($entry)) {
                            return $entry;
                        }

                        $val = $entry['value'] ?? null;
                        $label = $entry['label'] ?? null;

                        if ((empty($label) || $label === 'Empty') && ! empty($val)) {
                            if (is_numeric($val) || is_string($val)) {
                                $group = Group::find($val);
                                if ($group) {
                                    $entry['label'] = $group->name;

                                    return $entry;
                                }

                                $option = AttributeOption::find($val);
                                if ($option) {
                                    $entry['label'] = $option->name;

                                    return $entry;
                                }
                            }
                        }

                        return $entry;
                    };

                    if (isset($additional['new'])) {
                        $additional['new'] = $resolveBranchLabel($additional['new']);
                    }
                    if (isset($additional['old'])) {
                        $additional['old'] = $resolveBranchLabel($additional['old']);
                    }
                }

                $fixTimeFormat = function (?string $str): ?string {
                    if (! $str) {
                        return $str;
                    }

                    $cleaned = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], ' ', $str)));

                    return preg_replace_callback('/\b(\d{1,2}):(\d{2})\s*(AM|PM)\b/i', function ($m) {
                        $h = (int) $m[1];
                        $period = strtoupper($m[3]);
                        if ($h > 12) {
                            $h -= 12;
                        } elseif ($h === 0) {
                            $h = 12;
                        }

                        return sprintf('%d:%s %s', $h, $m[2], $period);
                    }, $cleaned);
                };

                if (isset($additional['old']['label']) && is_string($additional['old']['label'])) {
                    $additional['old']['label'] = $fixTimeFormat($additional['old']['label']);
                }
                if (isset($additional['new']['label']) && is_string($additional['new']['label'])) {
                    $additional['new']['label'] = $fixTimeFormat($additional['new']['label']);
                }
            }

            if (empty($additional) || (! isset($additional['new']) && ! isset($additional['old']))) {
                $additional = null;
            }
        }

        $user = $this->user ? (
            $this->user instanceof User
                ? new UserResource($this->user)
                : (is_array($this->user) ? $this->user : (is_object($this->user) ? (array) $this->user : null))
        ) : null;

        $isWhatsApp = str_starts_with((string) $this->title, '💬 Inbound WhatsApp Message') || str_starts_with((string) $this->title, '💬 WhatsApp Message') || $this->type === 'whatsapp';
        if ($isWhatsApp) {
            $direction = data_get($additional, 'direction');
            $fromNumber = data_get($additional, 'from');

            // Only inbound messages come from the Customer
            if ($direction === 'inbound' || $fromNumber || str_starts_with((string) $this->title, '💬 Inbound WhatsApp Message')) {
                $customerLabel = $fromNumber ? 'Customer (+'.ltrim((string) $fromNumber, '+').')' : 'Customer';
                $user = [
                    'id' => null,
                    'name' => $customerLabel,
                    'email' => null,
                    'image' => null,
                ];
            }
        }

        if ($this->type === 'email') {
            $direction = data_get($additional, 'direction');
            $folders = (array) data_get($additional, 'folders', []);
            $isInbound = ($direction === 'inbound' || in_array('inbox', $folders, true));
            if ($isInbound) {
                $fromData = data_get($additional, 'from');
                $senderName = 'Customer';
                if (is_array($fromData) && ! empty($fromData[0])) {
                    $firstFrom = $fromData[0];
                    $senderName = is_array($firstFrom) ? ($firstFrom['name'] ?? $firstFrom['value'] ?? 'Customer') : (string) $firstFrom;
                } elseif (is_string($fromData) && ! empty($fromData)) {
                    $senderName = $fromData;
                }
                $user = [
                    'id' => null,
                    'name' => 'Customer ('.strip_tags((string) $senderName).')',
                    'email' => null,
                    'image' => null,
                ];
            }
        }

        $isCall = ($this->type === 'call' || str_contains((string) $this->title, 'Call'));
        if ($isCall) {
            $direction = data_get($additional, 'direction');
            if ($direction === 'inbound' || str_starts_with((string) $this->title, '📞 Inbound Call')) {
                $callerNumber = data_get($additional, 'caller_number') ?? data_get($additional, 'from');
                $user = [
                    'id' => null,
                    'name' => $callerNumber ? 'Customer (+'.ltrim((string) $callerNumber, '+').')' : 'Customer',
                    'email' => null,
                    'image' => null,
                ];
            }
        }

        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id ?? null,
            'title' => $title,
            'type' => $this->type,
            'comment' => $this->comment,
            'additional' => $additional,
            'schedule_from' => $this->schedule_from,
            'schedule_to' => $this->schedule_to,
            'is_done' => $this->is_done,
            'user' => $user,
            'files' => ActivityFileResource::collection($this->files),
            'participants' => ActivityParticipantResource::collection($this->participants),
            'location' => $this->location,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'is_past_lead' => (bool) data_get($this->resource, 'is_past_lead', false),
        ];
    }
}
