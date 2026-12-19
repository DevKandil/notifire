<?php

namespace DevKandil\NotiFire\Tests\Unit;

use DevKandil\NotiFire\Channels\FcmChannel;
use DevKandil\NotiFire\FcmMessage;
use DevKandil\NotiFire\FcmService;
use DevKandil\NotiFire\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class FcmBadgeTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('fcm.project_id', 'test-project');
    }

    /**
     * An FcmService that skips the Google OAuth exchange, so the payload can be inspected with Http::fake().
     */
    protected function service(): FcmService
    {
        return new class extends FcmService {
            protected function getGoogleAccessToken(): string
            {
                return 'test-access-token';
            }
        };
    }

    protected function sentAps(): array
    {
        $aps = null;

        Http::assertSent(function (Request $request) use (&$aps) {
            $aps = $request['message']['apns']['payload']['aps'];

            return true;
        });

        return $aps;
    }

    #[Test]
    public function it_sends_the_badge_to_a_token()
    {
        Http::fake(['*' => Http::response(['name' => 'projects/test-project/messages/1'])]);

        $result = $this->service()
            ->withTitle('Title')
            ->withBody('Body')
            ->withBadge(3)
            ->sendNotification('test-token');

        $this->assertTrue($result);
        $this->assertSame(3, $this->sentAps()['badge']);
    }

    #[Test]
    public function it_sends_a_zero_badge_to_clear_it()
    {
        Http::fake(['*' => Http::response(['name' => 'projects/test-project/messages/1'])]);

        $this->service()
            ->withTitle('Title')
            ->withBody('Body')
            ->withBadge(0)
            ->sendNotification('test-token');

        $this->assertSame(0, $this->sentAps()['badge']);
    }

    #[Test]
    public function it_leaves_the_badge_out_when_not_set()
    {
        Http::fake(['*' => Http::response(['name' => 'projects/test-project/messages/1'])]);

        $this->service()
            ->withTitle('Title')
            ->withBody('Body')
            ->sendNotification('test-token');

        $this->assertArrayNotHasKey('badge', $this->sentAps());
    }

    #[Test]
    public function it_sends_the_badge_to_topics()
    {
        Http::fake(['*' => Http::response(['name' => 'projects/test-project/messages/1'])]);

        $result = $this->service()
            ->withTitle('Title')
            ->withBody('Body')
            ->withBadge(5)
            ->sendToTopics('news');

        $this->assertTrue($result);
        $this->assertSame(5, $this->sentAps()['badge']);
    }

    #[Test]
    public function it_sets_the_badge_on_a_message()
    {
        $message = FcmMessage::create('Title', 'Body')->badge(2);

        $this->assertSame(2, $message->badge);
    }

    #[Test]
    public function it_has_no_badge_on_a_message_by_default()
    {
        $this->assertNull(FcmMessage::create('Title', 'Body')->badge);
    }

    #[Test]
    public function the_channel_sends_the_badge_of_the_message()
    {
        Http::fake(['*' => Http::response(['name' => 'projects/test-project/messages/1'])]);

        $notifiable = new class {
            use Notifiable;

            public function routeNotificationForFcm($notification)
            {
                return 'test-token';
            }

            public function getKey()
            {
                return 1;
            }
        };

        $notification = new class extends Notification {
            public function toFcm($notifiable)
            {
                return FcmMessage::create('Title', 'Body')->badge(7);
            }
        };

        (new FcmChannel($this->service()))->send($notifiable, $notification);

        $this->assertSame(7, $this->sentAps()['badge']);
    }
}
