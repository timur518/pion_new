<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Models\Article;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ArticleTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_tags_are_saved_from_the_admin_form_and_returned_as_a_list(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
        foreach (['Create:Article', 'ViewAny:Article'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($admin);
        Filament::bootCurrentPanel();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Букеты',
                'slug' => 'flowers',
                'content' => '<p>Текст статьи.</p>',
                'tags' => 'Розы, , Букеты на свадьбу, Розы,',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Article::create(['title' => 'Без тегов', 'slug' => 'untagged', 'content' => 'Текст', 'is_active' => true]);

        $this->getJson('/api/v1/articles/flowers')
            ->assertOk()
            ->assertJsonPath('data.tags', ['Розы', 'Букеты на свадьбу']);
        $this->getJson('/api/v1/articles/untagged')
            ->assertOk()
            ->assertJsonPath('data.tags', []);
    }
}
