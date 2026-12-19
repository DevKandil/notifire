<?php

namespace DevKandil\NotiFire\Tests\Unit;

use DevKandil\NotiFire\Channels\FcmChannel;
use DevKandil\NotiFire\FcmMessage;
use DevKandil\NotiFire\FcmService;
use DevKandil\NotiFire\Tests\TestCase;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;

class FcmChannelTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected FcmChannel $channel;
    protected $fcmService;
    protected $notifiable;
    protected $notification;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fcmService = Mockery::mock(FcmService::class, []);
        $this->channel = new FcmChannel($this->fcmService);
        
        // Create a mock notifiable
        $this->notifiable = $this->makeNotifiable('test-fcm-token');

        // Create a mock notification
        $this->notification = new class extends Notification {
            public function toFcm($notifiable)
            {
                return new FcmMessage('Test Title', 'Test Body');
            }
        };
    }

    #[Test]
    public function it_sends_notification_through_fcm_channel()
    {
        $this->fcmService->shouldReceive('withTitle')->once()->with('Test Title')->andReturnSelf();
        $this->fcmService->shouldReceive('withBody')->once()->with('Test Body')->andReturnSelf();
        $this->stubOptionalSetters();

        $this->fcmService->shouldReceive('sendNotification')
            ->once()
            ->with('test-fcm-token')
            ->andReturn(true);

        $this->channel->send($this->notifiable, $this->notification);
    }

    #[Test]
    public function it_handles_missing_fcm_token()
    {
        $notifiable = $this->makeNotifiable(null);

        $this->fcmService->shouldNotReceive('sendNotification');

        $this->channel->send($notifiable, $this->notification);
    }

    #[Test]
    public function it_handles_invalid_notification_format()
    {
        $invalidNotification = new class extends Notification {
            public function toFcm($notifiable)
            {
                return 'invalid-format';
            }
        };

        $this->fcmService->shouldNotReceive('sendNotification');

        $this->channel->send($this->notifiable, $invalidNotification);
    }
    
    #[Test]
    public function it_sends_raw_message_format()
    {
        $rawNotification = new class extends Notification {
            public function toFcm($notifiable)
            {
                return [
                    'message' => [
                        'notification' => [
                            'title' => 'Raw Title',
                            'body' => 'Raw Body',
                        ],
                        'token' => 'test-fcm-token'
                    ]
                ];
            }
        };

        $this->fcmService->shouldReceive('fromRaw')
            ->once()
            ->with([
                'message' => [
                    'notification' => [
                        'title' => 'Raw Title',
                        'body' => 'Raw Body',
                    ],
                    'token' => 'test-fcm-token'
                ]
            ])
            ->andReturnSelf();

        $this->fcmService->shouldReceive('send')
            ->once()
            ->andReturn(json_decode(json_encode(['name' => 'test-message-id']), true));

        $this->channel->send($this->notifiable, $rawNotification);
    }

    #[Test]
    public function it_sends_notification_to_single_topic()
    {
        $topicNotification = new class extends Notification {
            public function toFcm($notifiable)
            {
                return FcmMessage::create('Topic News', 'Breaking news!')
                    ->toTopics('news');
            }
        };

        $this->fcmService->shouldReceive('withTitle')
            ->once()
            ->with('Topic News')
            ->andReturnSelf();

        $this->fcmService->shouldReceive('withBody')
            ->once()
            ->with('Breaking news!')
            ->andReturnSelf();

        $this->stubOptionalSetters();

        $this->fcmService->shouldReceive('sendToTopics')
            ->once()
            ->with('news')
            ->andReturn(true);

        $this->channel->send($this->notifiable, $topicNotification);
    }

    #[Test]
    public function it_sends_notification_to_multiple_topics()
    {
        $topicNotification = new class extends Notification {
            public function toFcm($notifiable)
            {
                return FcmMessage::create('Multi Topic', 'Update for all')
                    ->toTopics(['news', 'updates']);
            }
        };

        $this->fcmService->shouldReceive('withTitle')
            ->once()
            ->with('Multi Topic')
            ->andReturnSelf();

        $this->fcmService->shouldReceive('withBody')
            ->once()
            ->with('Update for all')
            ->andReturnSelf();

        $this->stubOptionalSetters();

        $this->fcmService->shouldReceive('sendToTopics')
            ->once()
            ->with(['news', 'updates'])
            ->andReturn(true);

        $this->channel->send($this->notifiable, $topicNotification);
    }

    /**
     * Let the channel call any of the service's optional with*() setters.
     */
    protected function stubOptionalSetters(): void
    {
        foreach (get_class_methods(FcmService::class) as $method) {
            if (str_starts_with($method, 'with') && !in_array($method, ['withTitle', 'withBody'], true)) {
                $this->fcmService->shouldReceive($method)->andReturnSelf();
            }
        }
    }

    protected function makeNotifiable(?string $token): object
    {
        return new class($token) {
            use Notifiable;

            public function __construct(private ?string $token)
            {
            }

            public function routeNotificationForFcm($notification)
            {
                return $this->token;
            }

            public function getKey()
            {
                return 1;
            }
        };
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}