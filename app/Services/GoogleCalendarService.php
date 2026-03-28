<?php

namespace App\Services;

use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Google_Service_Calendar_EventDateTime;
use Google_Service_Calendar_ConferenceData;
use Google_Service_Calendar_CreateConferenceRequest;
use Google_Service_Calendar_ConferenceSolutionKey;
use Exception;
use Illuminate\Support\Facades\Log;

class GoogleCalendarService
{
    protected $client;
    protected $service;

    public function __construct()
    {
        $this->initializeClient();
    }

    /**
     * Initialize Google Client
     */
    protected function initializeClient()
    {
        try {
            $this->client = new Google_Client();
            $this->client->setApplicationName(config('google.application_name'));
            $this->client->setScopes(config('google.scopes'));

            $credentialsPath = config('google.credentials_path');

            if (!$credentialsPath || !file_exists($credentialsPath)) {
                throw new Exception('Google credentials file not found');
            }

            $this->client->setAuthConfig($credentialsPath);
            $this->service = new Google_Service_Calendar($this->client);
        } catch (Exception $e) {
            Log::error('Failed to initialize Google Calendar client: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a meeting event with Google Meet link
     *
     * @param string $title
     * @param string $description
     * @param \DateTime $startTime
     * @param \DateTime $endTime
     * @param array $attendees Email addresses of attendees
     * @return array ['event_id' => string, 'meet_link' => string]
     * @throws Exception
     */
    public function createMeetingEvent($title, $description, $startTime, $endTime, $attendees = [])
    {
        try {
            $event = new Google_Service_Calendar_Event([
                'summary' => $title,
                'description' => $description,
                'start' => [
                    'dateTime' => $startTime->format('c'),
                    'timeZone' => config('app.timezone', 'Asia/Ho_Chi_Minh'),
                ],
                'end' => [
                    'dateTime' => $endTime->format('c'),
                    'timeZone' => config('app.timezone', 'Asia/Ho_Chi_Minh'),
                ],
            ]);

            // Add attendees if provided
            if (!empty($attendees)) {
                $attendeeList = [];
                foreach ($attendees as $email) {
                    $attendeeList[] = ['email' => $email];
                }
                $event->setAttendees($attendeeList);
            }

            $calendarId = config('google.calendar_id', 'primary');

            // Create basic event first
            $createdEvent = $this->service->events->insert(
                $calendarId,
                $event
            );

            // Check if Google automatically added a hangout link
            $meetLink = $createdEvent->getHangoutLink();

            if ($meetLink) {
                // Great! Google added it automatically
                return [
                    'event_id' => $createdEvent->getId(),
                    'meet_link' => $meetLink,
                ];
            }

            // If no automatic link, try to add conference data manually
            // Create a simple conference request
            $conferenceData = new Google_Service_Calendar_ConferenceData();
            $createRequest = new Google_Service_Calendar_CreateConferenceRequest();
            $createRequest->setRequestId(uniqid('meet_', true));
            $conferenceData->setCreateRequest($createRequest);

            $createdEvent->setConferenceData($conferenceData);

            // Update the event with conference data
            try {
                $updatedEvent = $this->service->events->patch(
                    $calendarId,
                    $createdEvent->getId(),
                    $createdEvent,
                    ['conferenceDataVersion' => 1]
                );

                $meetLink = $updatedEvent->getHangoutLink();

                if (!$meetLink && $updatedEvent->getConferenceData()) {
                    $confData = $updatedEvent->getConferenceData();
                    $entryPoints = $confData->getEntryPoints();
                    if ($entryPoints) {
                        foreach ($entryPoints as $ep) {
                            if ($ep->getEntryPointType() === 'video') {
                                $meetLink = $ep->getUri();
                                break;
                            }
                        }
                    }
                }

                if ($meetLink) {
                    return [
                        'event_id' => $updatedEvent->getId(),
                        'meet_link' => $meetLink,
                    ];
                }
            } catch (Exception $updateException) {
                Log::warning('Failed to add conference data: ' . $updateException->getMessage());
            }

            // If still no Meet link, return event without it
            // Don't throw exception, just log warning
            Log::warning('Created calendar event but could not add Google Meet link. Event ID: ' . $createdEvent->getId());

            throw new Exception('Service account cannot create Google Meet links. Please use OAuth 2.0 or manual link input.');

        } catch (Exception $e) {
            Log::error('Failed to create Google Calendar event: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing meeting event
     *
     * @param string $eventId
     * @param string $title
     * @param string $description
     * @param \DateTime $startTime
     * @param \DateTime $endTime
     * @return bool
     */
    public function updateMeetingEvent($eventId, $title, $description, $startTime, $endTime)
    {
        try {
            $calendarId = config('google.calendar_id', 'primary');
            $event = $this->service->events->get($calendarId, $eventId);

            $event->setSummary($title);
            $event->setDescription($description);
            $event->setStart(new Google_Service_Calendar_EventDateTime([
                'dateTime' => $startTime->format('c'),
                'timeZone' => config('app.timezone', 'Asia/Ho_Chi_Minh'),
            ]));
            $event->setEnd(new Google_Service_Calendar_EventDateTime([
                'dateTime' => $endTime->format('c'),
                'timeZone' => config('app.timezone', 'Asia/Ho_Chi_Minh'),
            ]));

            $this->service->events->update($calendarId, $eventId, $event);

            return true;
        } catch (Exception $e) {
            Log::error('Failed to update Google Calendar event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a meeting event
     *
     * @param string $eventId
     * @return bool
     */
    public function deleteMeetingEvent($eventId)
    {
        try {
            $calendarId = config('google.calendar_id', 'primary');
            $this->service->events->delete($calendarId, $eventId);

            return true;
        } catch (Exception $e) {
            Log::error('Failed to delete Google Calendar event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get event details
     *
     * @param string $eventId
     * @return Google_Service_Calendar_Event|null
     */
    public function getEvent($eventId)
    {
        try {
            $calendarId = config('google.calendar_id', 'primary');
            return $this->service->events->get($calendarId, $eventId);
        } catch (Exception $e) {
            Log::error('Failed to get Google Calendar event: ' . $e->getMessage());
            return null;
        }
    }
}
