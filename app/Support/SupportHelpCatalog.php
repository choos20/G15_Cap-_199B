<?php

namespace App\Support;

final class SupportHelpCatalog
{
    /**
     * Help Center topic cards aligned with ProjectLink's 8 support categories.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function categories(): array
    {
        return [
            [
                'slug' => 'proposal_submission_tracking',
                'title' => 'Proposals',
                'full_title' => 'Proposal Submission and Tracking',
                'summary' => 'Submission steps, required attachments, return revisions, and approval tracking.',
                'icon' => 'file',
                'accent' => 'emerald',
                'office' => 'CELP Secretary',
                'guides' => [
                    'Open Proposals > Submit Proposal from your dashboard and complete all required fields.',
                    'Attach official CELP forms downloaded from the Templates module in PDF or DOCX format.',
                    'Track every approval stage (CELP Secretary, CELP Coordinator, CELP Head, and CSA Director) in Proposal Tracking.',
                ],
            ],
            [
                'slug' => 'volunteer_applications',
                'title' => 'Applications',
                'full_title' => 'Volunteer Applications',
                'summary' => 'Applying to community extension activities, waitlists, and approval status.',
                'icon' => 'users',
                'accent' => 'blue',
                'office' => 'CELP Secretary',
                'guides' => [
                    'Browse open community extension activities from the Participant Dashboard and click Apply.',
                    'Check My Applications to see if your slot is Pending, Approved, Waitlisted, or Declined.',
                    'Contact the CELP Secretary if an activity deadline or slot count appears incorrect.',
                ],
            ],
            [
                'slug' => 'attendance_concerns',
                'title' => 'Attendance',
                'full_title' => 'Attendance Concerns',
                'summary' => 'QR check-in/check-out records, missed scans, and attendance verification.',
                'icon' => 'check-circle',
                'accent' => 'amber',
                'office' => 'CELP Coordinator',
                'guides' => [
                    'Present your participant QR code during check-in and check-out to record verified hours.',
                    'Project Initiators can review attendance logs under Attendance Records.',
                    'Submit an Attendance Concern ticket with supporting proof if your scan failed to record.',
                ],
            ],
            [
                'slug' => 'narrative_reports',
                'title' => 'Narrative Reports',
                'full_title' => 'Narrative Reports',
                'summary' => 'Post-activity narrative submissions, photo attachments, and review feedback.',
                'icon' => 'clipboard',
                'accent' => 'teal',
                'office' => 'CELP Secretary',
                'guides' => [
                    'Narrative reports unlock after an activity is marked completed.',
                    'Upload required documentation and photos before submitting for CELP review.',
                    'If a report is returned for revision, review the remarks and resubmit from the same record.',
                ],
            ],
            [
                'slug' => 'certificates_compliance',
                'title' => 'Certificates & CSA',
                'full_title' => 'Certificates and Compliance',
                'summary' => 'Certificate downloads, name corrections, and CSA clearance documents.',
                'icon' => 'star',
                'accent' => 'violet',
                'office' => 'CSA Director',
                'guides' => [
                    'Verified participants can download certificates once attendance and evaluation requirements are complete.',
                    'Student Organizations must submit CSA compliance documents and signed LOIs through the CSA module.',
                    'For name spelling corrections or missing clearances, open a Certificates and Compliance ticket.',
                ],
            ],
            [
                'slug' => 'account_login',
                'title' => 'Account & Security',
                'full_title' => 'Account and Login Issues',
                'summary' => 'Password recovery, MFA/authenticator setup, mobile OTP, and profile updates.',
                'icon' => 'shield',
                'accent' => 'rose',
                'office' => 'System Administrator (CELP Head)',
                'guides' => [
                    'Use Forgot Password on the login page to reset your password via email OTP.',
                    'Manage two-factor authentication (MFA), recovery codes, and mobile verification under Account Security.',
                    'Contact the CELP Office or submit an Account ticket if your account is inactive or locked.',
                ],
            ],
            [
                'slug' => 'system_errors_technical',
                'title' => 'Technical Issues',
                'full_title' => 'System Errors and Technical Problems',
                'summary' => 'Unexpected page errors, upload failures, slow loading, or display bugs.',
                'icon' => 'info',
                'accent' => 'slate',
                'office' => 'System Administrator (CELP Head)',
                'guides' => [
                    'Include the page URL, steps to reproduce, and a screenshot when reporting a bug.',
                    'Check that uploaded files are within the allowed file format and size limits.',
                    'Clear your browser cache or try another browser if a button or form fails to respond.',
                ],
            ],
            [
                'slug' => 'general_questions',
                'title' => 'General Inquiries',
                'full_title' => 'General Questions and Other Concerns',
                'summary' => 'CELP procedures, schedules, templates, and other community extension questions.',
                'icon' => 'circle-help',
                'accent' => 'cyan',
                'office' => 'CELP Secretary',
                'guides' => [
                    'Check the Announcements center (megaphone icon) for latest CELP advisories and deadlines.',
                    'Download official forms from the Templates section before drafting new submissions.',
                    'Submit a General Questions ticket if your concern does not fit another category.',
                ],
            ],
        ];
    }

    /**
     * Frequently Asked Questions displayed before users submit a ticket.
     *
     * @return array<int, array<string, string>>
     */
    public static function faqs(): array
    {
        return [
            [
                'category' => 'proposal_submission_tracking',
                'question' => 'How do I submit a community extension proposal?',
                'answer' => 'Go to Proposals in your dashboard sidebar, complete the proposal form, attach the required documents using the official CELP templates, and click Submit. Once submitted, it automatically enters the CELP review workflow.',
            ],
            [
                'category' => 'proposal_submission_tracking',
                'question' => 'Why is my proposal still pending?',
                'answer' => 'Proposals move sequentially through CELP Secretary, CELP Coordinator, CELP Head, and (for student organizations) CSA Director review. Open Proposal Tracking to see the current stage and any remarks or requested revisions.',
            ],
            [
                'category' => 'narrative_reports',
                'question' => 'How do I submit a narrative report?',
                'answer' => 'After your activity is marked completed, open the Narrative Reports module from your dashboard, select the completed activity, attach the required documentation, and submit it for review.',
            ],
            [
                'category' => 'volunteer_applications',
                'question' => 'How do I know if my volunteer application was approved?',
                'answer' => 'Check the Notifications bell in the top bar or open My Applications in your Participant Dashboard. Approved applications show your confirmed slot and QR pass for attendance.',
            ],
            [
                'category' => 'attendance_concerns',
                'question' => 'What should I do if my attendance QR scan was not recorded?',
                'answer' => 'First ask the activity organizer to verify the session attendance list. If it is still missing, submit an Attendance Concerns support ticket with the activity title, date, and any proof of attendance.',
            ],
            [
                'category' => 'certificates_compliance',
                'question' => 'How do I download my certificate?',
                'answer' => 'Visit the Certificates section in your dashboard once your attendance is verified and any required post-activity evaluation is completed. If your name needs correction or the certificate is unavailable, submit a Certificates and Compliance ticket.',
            ],
            [
                'category' => 'account_login',
                'question' => 'I cannot log in or update my security settings. What should I do?',
                'answer' => 'Use the Forgot Password link on the sign-in page for password recovery. If you are locked out, lost MFA access, or need an account reactivated, submit an Account and Login Issues ticket or contact the CELP Office.',
            ],
            [
                'category' => 'system_errors_technical',
                'question' => 'What information should I include when reporting a system error?',
                'answer' => 'Include the page where the error happened, what you clicked, the exact error message shown, and a screenshot if possible. This helps the system administrator resolve the issue much faster.',
            ],
        ];
    }
}
