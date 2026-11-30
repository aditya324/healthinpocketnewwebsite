<?php

use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('categories lists active categories in catalog order', function () {
    Category::query()->where('slug', 'seo')->update(['is_active' => false]);

    $this->getJson(route('api.categories.index'))
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'development')
        ->assertJsonPath('data.0.name', 'Development')
        ->assertJsonPath('data.0.show_on_home', true)
        ->assertJsonPath('data.0.parent', null)
        ->assertJsonMissingPath('data.0.id')
        ->assertJsonFragment([
            'name' => 'Digital Marketing',
            'slug' => 'digital-marketing',
            'tagline' => 'Elevate your brand with industrial-scale marketing solutions.',
        ])
        ->assertJsonMissing(['slug' => 'seo']);
});

test('a category returns its public details', function () {
    $this->getJson(route('api.categories.show', 'catalog-seo-sem'))
        ->assertOk()
        ->assertJsonPath('data.name', 'SEO & SEM')
        ->assertJsonPath('data.slug', 'catalog-seo-sem')
        ->assertJsonPath('data.parent.slug', 'digital-marketing')
        ->assertJsonPath('data.parent.name', 'Digital Marketing')
        ->assertJsonMissingPath('data.id');
});

test('a category returns the public URL of its image', function () {
    $this->getJson(route('api.categories.show', 'digital-marketing'))
        ->assertOk()
        ->assertJsonPath('data.image_url', asset('assets/categories/category-digital-marketing.jpg'));
});

test('a category without an image returns a null image url', function () {
    $this->getJson(route('api.categories.show', 'social-media'))
        ->assertOk()
        ->assertJsonPath('data.image_url', null);
});

test('an inactive or unknown category returns 404', function () {
    $category = Category::query()->where('slug', 'seo')->firstOrFail();
    $category->update(['is_active' => false]);

    $this->getJson(route('api.categories.show', $category))
        ->assertNotFound();

    $this->getJson(route('api.categories.show', 'missing-category'))
        ->assertNotFound();
});

test('best selling packages lists the active marketplace best sellers', function () {
    $this->getJson(route('api.best-selling-packages.index'))
        ->assertOk()
        ->assertJsonCount(8, 'data')
        ->assertJsonFragment([
            'name' => 'E-commerce Website Setup & Development',
            'slug' => 'ecommerce-website-setup-development',
            'price' => '4500.00',
            'image_url' => asset('assets/services/bestseller-ecommerce.jpg'),
            'url' => route('services.show', 'ecommerce-website-setup-development'),
        ])
        ->assertJsonFragment([
            'name' => 'Development',
            'slug' => 'development',
        ])
        ->assertJsonFragment([
            'name' => 'Growth Marketing Partner',
            'slug' => 'growth-marketing-partner',
            'price' => '35000.00',
        ])
        ->assertJsonMissing(['slug' => 'instagram-marketing']);
});

test('best selling packages omits an inactive service', function () {
    Service::query()->where('slug', 'ppc-campaign-setup-management')->update(['is_active' => false]);

    $this->getJson(route('api.best-selling-packages.index'))
        ->assertOk()
        ->assertJsonCount(7, 'data')
        ->assertJsonMissing(['slug' => 'ppc-campaign-setup-management'])
        ->assertJsonFragment(['slug' => 'ecommerce-website-setup-development']);
});
