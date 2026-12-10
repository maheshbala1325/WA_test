<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - {{ config('app.name', 'CRM') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #eff6ff;
            --text-main: #0f172a;
            --text-muted: #475569;
            --text-sub: #64748b;
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --border-color: #e2e8f0;
            --tag-bg: #e0e7ff;
            --tag-text: #3730a3;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-main);
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }

        header {
            background-color: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 50;
            backdrop-filter: blur(8px);
            background: rgba(255, 255, 255, 0.95);
        }

        .header-container {
            max-width: 960px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand-logo {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .brand-badge {
            background: var(--primary-light);
            color: var(--primary);
            font-size: 0.75rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 9999px;
            border: 1px solid #bfdbfe;
        }

        .hero {
            background: linear-gradient(180deg, #ffffff 0%, var(--bg-page) 100%);
            border-bottom: 1px solid var(--border-color);
            padding: 48px 24px 36px;
            text-align: center;
        }

        .hero h1 {
            font-size: 2.25rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.025em;
            margin-bottom: 12px;
        }

        .hero p {
            font-size: 1rem;
            color: var(--text-muted);
            max-width: 600px;
            margin: 0 auto 16px;
        }

        .hero-meta {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            font-size: 0.85rem;
            color: var(--text-sub);
            background: var(--bg-card);
            padding: 6px 16px;
            border-radius: 9999px;
            border: 1px solid var(--border-color);
        }

        .main-container {
            max-width: 960px;
            margin: 36px auto;
            padding: 0 24px 64px;
        }

        .content-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            padding: 40px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 4px 12px rgba(0, 0, 0, 0.02);
        }

        .section {
            margin-bottom: 36px;
            padding-bottom: 32px;
            border-bottom: 1px solid var(--border-color);
        }

        .section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        h2 {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 0.85rem;
            font-weight: 700;
            border-radius: 8px;
        }

        p {
            font-size: 0.95rem;
            color: var(--text-muted);
            margin-bottom: 14px;
            line-height: 1.7;
        }

        ul, ol {
            margin: 12px 0 16px 24px;
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        li {
            margin-bottom: 8px;
            line-height: 1.6;
        }

        li strong {
            color: var(--text-main);
        }

        .highlight-box {
            background: var(--primary-light);
            border-left: 4px solid var(--primary);
            border-radius: 0 8px 8px 0;
            padding: 16px 20px;
            margin: 16px 0;
            font-size: 0.92rem;
            color: #1e3a8a;
        }

        .highlight-box p {
            color: #1e3a8a;
            margin-bottom: 0;
        }

        .alert-box {
            background: #fefce8;
            border-left: 4px solid #eab308;
            border-radius: 0 8px 8px 0;
            padding: 16px 20px;
            margin: 16px 0;
            font-size: 0.92rem;
            color: #713f12;
        }

        .alert-box p {
            color: #713f12;
            margin-bottom: 0;
        }

        .contact-card {
            background: var(--bg-page);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            padding: 20px;
            margin-top: 16px;
        }

        .contact-card p {
            margin-bottom: 6px;
            font-size: 0.9rem;
        }

        a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        a:hover {
            text-decoration: underline;
        }

        footer {
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-sub);
            padding: 24px;
            border-top: 1px solid var(--border-color);
            background: var(--bg-card);
        }

        @media (max-width: 640px) {
            .content-card {
                padding: 24px 18px;
            }

            .hero h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>

    <header>
        <div class="header-container">
            <a href="/" class="brand-logo">
                {{ config('app.name', 'Kadit CRM') }}
                <span class="brand-badge">Legal</span>
            </a>
            <span style="font-size: 0.85rem; color: var(--text-sub);">Kadit Innovations LLC</span>
        </div>
    </header>

    <div class="hero">
        <h1>Privacy Policy</h1>
        <p>Information on how our CRM platform collects, uses, protects, and handles customer data and messaging interactions.</p>
        <div class="hero-meta">
            <span><strong>Effective Date:</strong> September 9, 2026</span>
            <span>•</span>
            <span><strong>Last Updated:</strong> September 2026</span>
        </div>
    </div>

    <div class="main-container">
        <div class="content-card">

            <!-- Section 1 -->
            <div class="section">
                <h2><span class="section-number">1</span> Introduction</h2>
                <p>
                    This Privacy Policy describes how <strong>Kadit Innovations LLC</strong> ("Company", "we", "us", or "our") handles personal data when you interact with our Customer Relationship Management platform (the "CRM") and associated communication services, including the Meta WhatsApp Business Cloud API, email communication, and telephony integrations.
                </p>
                <p>
                    We are committed to respecting your privacy, safeguarding personal information, and adhering to applicable data privacy regulations, including GDPR, CCPA, and Meta Platform Policies.
                </p>
            </div>

            <!-- Section 2 -->
            <div class="section">
                <h2><span class="section-number">2</span> Information We Collect</h2>
                <p>In operating our CRM and messaging services, we may collect and process the following categories of information:</p>
                <ul>
                    <li><strong>Contact Information:</strong> Full name, phone numbers, email addresses, job title, and organization name.</li>
                    <li><strong>WhatsApp & Messaging Data:</strong> Inbound and outbound WhatsApp messages, timestamps, message delivery statuses, media attachments (images, documents, audio), and phone number identifiers (WhatsApp ID / phone number).</li>
                    <li><strong>Customer Support & Lead History:</strong> Inquiries, customer notes, call logs, activity timelines, and correspondence records managed by authorized CRM agents.</li>
                    <li><strong>Technical & Usage Metadata:</strong> IP addresses, browser types, session IDs, and webhook interaction timestamps used for service reliability and security logging.</li>
                </ul>
            </div>

            <!-- Section 3 -->
            <div class="section">
                <h2><span class="section-number">3</span> How We Use Your Information</h2>
                <p>We process collected data exclusively for legitimate business and customer service purposes, including:</p>
                <ul>
                    <li>Delivering and managing customer communications via WhatsApp, email, and phone.</li>
                    <li>Responding to inbound queries, quotations, support requests, and service inquiries.</li>
                    <li>Maintaining accurate customer records and conversation timelines for authorized sales and support agents.</li>
                    <li>Monitoring system uptime, troubleshooting errors, and preventing fraud or abuse.</li>
                </ul>
                <div class="highlight-box">
                    <p><strong>Note on Sale of Data:</strong> We do not sell, rent, or trade customer personal data or WhatsApp conversation records to any third-party advertisers or data brokers.</p>
                </div>
            </div>

            <!-- Section 4 -->
            <div class="section">
                <h2><span class="section-number">4</span> Meta WhatsApp Cloud API Integration</h2>
                <p>
                    Our CRM utilizes the <strong>Meta WhatsApp Business Cloud API</strong> (provided by Meta Platforms, Inc.) to deliver two-way messaging between our support/sales agents and customers.
                </p>
                <ul>
                    <li>When you communicate with us via WhatsApp, your message content and phone number are transmitted through Meta's secure Cloud infrastructure.</li>
                    <li>All WhatsApp messaging conforms to Meta's Commercial Terms, Business Terms, and WhatsApp Business Messaging Policies.</li>
                    <li>Customer messages are stored securely within our private CRM database to maintain conversation continuity with assigned agents.</li>
                </ul>
            </div>

            <!-- Section 5 -->
            <div class="section">
                <h2><span class="section-number">5</span> Data Storage & Security</h2>
                <p>
                    We implement stringent technical and organizational security measures to protect your personal data from unauthorized access, loss, or alteration:
                </p>
                <ul>
                    <li><strong>Encryption:</strong> All data transmitted between clients, Meta servers, and our CRM is encrypted using Transport Layer Security (TLS/HTTPS).</li>
                    <li><strong>Access Control:</strong> Only authenticated, role-authorized agents and administrators have access to customer records and messaging histories.</li>
                    <li><strong>Secure Hosting:</strong> CRM databases and backups are hosted in secured, firewalled environments with regular maintenance and audit logs.</li>
                </ul>
            </div>

            <!-- Section 6 -->
            <div class="section">
                <h2><span class="section-number">6</span> Data Retention Policy</h2>
                <p>
                    We retain customer communication records and lead timelines only for as long as necessary to fulfill the business purposes outlined in this policy, service active business relationships, or comply with legal, tax, and auditing obligations. When data is no longer required, it is securely archived or permanently deleted.
                </p>
            </div>

            <!-- Section 7: Required by Meta for App Review -->
            <div class="section" id="data-deletion">
                <h2><span class="section-number">7</span> User Data Deletion Instructions</h2>
                <p>
                    In accordance with Meta Platform Rules and global privacy regulations, users have the right to request the deletion of their personal data, contact information, and conversation history stored within our CRM.
                </p>
                <div class="alert-box">
                    <p><strong>How to request data deletion:</strong></p>
                    <ol style="margin-left: 20px; margin-top: 8px;">
                        <li>Send an email to <a href="mailto:contact@kaditinnovations.com">contact@kaditinnovations.com</a> with the subject line: <code>Data Deletion Request - CRM</code>.</li>
                        <li>Include your registered name and the phone number / email address you used to communicate with us.</li>
                        <li>Our Data Protection team will verify the identity and permanently purge your customer record, messages, and associated metadata from our database within <strong>30 days</strong>.</li>
                        <li>A formal written confirmation will be sent to you once the deletion is complete.</li>
                    </ol>
                </div>
            </div>

            <!-- Section 8 -->
            <div class="section">
                <h2><span class="section-number">8</span> Your Rights</h2>
                <p>Depending on your jurisdiction, you may have the following statutory rights regarding your personal information:</p>
                <ul>
                    <li><strong>Right of Access:</strong> You may request a copy of the personal data we hold about you.</li>
                    <li><strong>Right to Rectification:</strong> You may request corrections to inaccurate or incomplete contact records.</li>
                    <li><strong>Right to Erasure:</strong> You may request deletion of your information as detailed in Section 7.</li>
                    <li><strong>Right to Opt-Out:</strong> You may opt out of receiving WhatsApp messages at any time simply by replying <code>STOP</code> to our WhatsApp number.</li>
                </ul>
            </div>

            <!-- Section 9 -->
            <div class="section">
                <h2><span class="section-number">9</span> Contact Us</h2>
                <p>If you have questions, concerns, or requests regarding this Privacy Policy or our data handling practices, please contact us:</p>
                <div class="contact-card">
                    <p><strong>Kadit Innovations LLC</strong></p>
                    <p>Dallas, TX, United States - 75009</p>
                    <p><strong>Email:</strong> <a href="mailto:contact@kaditinnovations.com">contact@kaditinnovations.com</a></p>
                    <p><strong>Website:</strong> <a href="https://kaditinnovations.com" target="_blank" rel="noopener">https://kaditinnovations.com</a></p>
                </div>
            </div>

        </div>
    </div>

    <footer>
        <p>&copy; 2026 Kadit Innovations LLC. All rights reserved. • <a href="/privacy-policy">Privacy Policy</a> • <a href="/data-deletion">Data Deletion</a></p>
    </footer>

</body>
</html>
