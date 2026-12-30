<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/help')->assertRedirect('/login');
    }

    public function test_staff_see_images_and_captioned_videos(): void
    {
        $branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $staff = User::query()->create([
            'name' => 'Staff One',
            'email' => 'staff@axcess.test',
            'password' => 'password',
            'role' => 'staff',
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $html = $this->actingAs($staff)->get('/help')->assertOk()->getContent();

        $this->assertSame(5, substr_count($html, 'images/help/'));
        $this->assertSame(2, substr_count($html, '<video'));
        $this->assertSame(2, substr_count($html, 'kind="captions"'));
    }

    public function test_every_media_file_the_page_uses_exists(): void
    {
        foreach ([
            'images/help/leave-form.png',
            'images/help/leave-approval.png',
            'images/help/roster-week.png',
            'images/help/today-coverage.png',
            'images/help/standby-list.png',
            'media/help/leave-walkthrough.mp4',
            'media/help/leave-walkthrough-poster.png',
            'media/help/leave-walkthrough.en.vtt',
            'media/help/handover-briefing.mp4',
            'media/help/handover-briefing-poster.png',
            'media/help/handover-briefing.en.vtt',
        ] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }
}
