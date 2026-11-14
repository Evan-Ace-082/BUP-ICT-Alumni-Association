<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InternshipApplicationStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public JobApplication $application) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $job = $this->application->job;
        $status = $this->application->status;

        $mail = (new MailMessage)
            ->subject("Application Update: {$job->title} at {$job->company}")
            ->greeting("Hello {$notifiable->name},");

        if ($status === JobApplication::STATUS_SHORTLISTED) {
            $mail->line("Congratulations! Your application for **{$job->title}** at **{$job->company}** has been **shortlisted**.")
                ->line('The hiring team has selected your profile for the next stage of the evaluation process.');
        } elseif ($status === JobApplication::STATUS_INTERVIEW) {
            $mail->line("Exciting news! You have been invited for an **interview** for **{$job->title}** at **{$job->company}**.")
                ->line('Please check your email and the application portal for interview details and scheduling instructions.');
        } elseif ($status === JobApplication::STATUS_ACCEPTED) {
            $mail->line("Congratulations! We are pleased to inform you that your application for **{$job->title}** at **{$job->company}** has been **accepted**.")
                ->line('The team will be in touch with you regarding the onboarding process.');
        } elseif ($status === JobApplication::STATUS_REJECTED) {
            $mail->line("Thank you for your interest and the time you invested in applying for **{$job->title}** at **{$job->company}**.")
                ->line('After careful review, the hiring team has decided to proceed with other candidates at this time. We encourage you to explore other internship opportunities on the portal.');
        } elseif ($status === JobApplication::STATUS_UNDER_REVIEW) {
            $mail->line("Your application for **{$job->title}** at **{$job->company}** is now **under active review** by the hiring team.");
        } else {
            $mail->line("The status of your application for **{$job->title}** at **{$job->company}** has been updated to: **{$this->application->status_label}**.");
        }

        if (!empty($this->application->notes)) {
            $mail->line("Reviewer Note: \"{$this->application->notes}\"");
        }

        $mail->action('View Application Status', route('dashboard.internships.applications.show', $this->application->id))
            ->line('Keep your profile and portfolio updated for future opportunities.');

        return $mail;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'internship_application_status_updated',
            'job_application_id' => $this->application->id,
            'job_listing_id' => $this->application->job_listing_id,
            'job_title' => $this->application->job->title,
            'company' => $this->application->job->company,
            'status' => $this->application->status,
            'status_label' => $this->application->status_label,
            'notes' => $this->application->notes,
            'message' => "Your application status for {$this->application->job->title} at {$this->application->job->company} has been updated to {$this->application->status_label}.",
        ];
    }
}

