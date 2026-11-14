<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InternshipApplicationSubmitted extends Notification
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

        return (new MailMessage)
            ->subject("Application Submitted: {$job->title} at {$job->company}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Thank you for submitting your internship application for **{$job->title}** at **{$job->company}**.")
            ->line('Your application has been received and is currently under review.')
            ->line("Applied on: {$this->application->created_at->format('M d, Y h:i A')}")
            ->action('View My Applications', route('dashboard.internships.my-applications'))
            ->line('You will be notified whenever there is an update on your application status.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'internship_application_submitted',
            'job_application_id' => $this->application->id,
            'job_listing_id' => $this->application->job_listing_id,
            'job_title' => $this->application->job->title,
            'company' => $this->application->job->company,
            'status' => $this->application->status,
            'message' => "You successfully applied for {$this->application->job->title} at {$this->application->job->company}.",
        ];
    }
}

