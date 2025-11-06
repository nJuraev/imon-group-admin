<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\News\Models\News;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Requests\UpdateNewsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    /**
     * Display a listing of the news.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');
        $category = $request->input('category');
        $isActive = $request->input('is_active');

        $query = News::query()->with('media')->latest();

        // Search by title
        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }

        // Filter by category
        if ($category) {
            $query->where('category', $category);
        }

        // Filter by active status
        if ($isActive !== null) {
            $query->where('is_active', $isActive === 'true' || $isActive === '1');
        }

        $news = $query->paginate($perPage);

        // Add featured image URLs to each news item
        $news->getCollection()->transform(function ($item) {
            return $this->transformNewsItem($item);
        });

        return response()->json([
            'success' => true,
            'data' => $news->items(),
            'meta' => [
                'current_page' => $news->currentPage(),
                'last_page' => $news->lastPage(),
                'per_page' => $news->perPage(),
                'total' => $news->total(),
            ]
        ]);
    }

    /**
     * Store a newly created news in storage.
     */
    public function store(StoreNewsRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $data = $request->only([
                'title',
                'slug',
                'content',
                'excerpt',
                'category',
                'is_featured',
                'is_active',
                'published_at'
            ]);

            // Generate slug if not provided
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['title']);
            }

            // Set defaults
            $data['is_featured'] = isset($data['is_featured']) ? filter_var($data['is_featured'], FILTER_VALIDATE_BOOLEAN) : false;
            $data['is_active'] = isset($data['is_active']) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) : true;
            $data['views_count'] = 0;

            $news = News::create($data);

            // Handle featured image upload
            if ($request->hasFile('featured_image')) {
                $news->addMediaFromRequest('featured_image')
                    ->toMediaCollection(News::MEDIA_COLLECTION_FEATURED_IMAGE);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Новость успешно создана',
                'data' => $this->transformNewsItem($news->fresh(['media']))
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(__METHOD__ . ' - Failed to create news', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Не удалось создать новость: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified news.
     */
    public function show(int $id): JsonResponse
    {
        $news = News::with('media')->find($id);

        if (!$news) {
            return response()->json([
                'success' => false,
                'message' => 'Новость не найдена'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformNewsItem($news)
        ]);
    }

    /**
     * Update the specified news in storage.
     */
    public function update(UpdateNewsRequest $request, int $id): JsonResponse
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json([
                'success' => false,
                'message' => 'Новость не найдена'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $data = $request->only([
                'title',
                'slug',
                'content',
                'excerpt',
                'category',
                'is_featured',
                'is_active',
                'published_at'
            ]);

            // Generate slug if not provided
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['title']);
            }

            // Convert boolean values
            if (isset($data['is_featured'])) {
                $data['is_featured'] = filter_var($data['is_featured'], FILTER_VALIDATE_BOOLEAN);
            }
            if (isset($data['is_active'])) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            }

            $news->update($data);

            // Handle featured image upload
            if ($request->hasFile('featured_image')) {
                // Delete old image
                $news->clearMediaCollection(News::MEDIA_COLLECTION_FEATURED_IMAGE);
                
                // Upload new image
                $news->addMediaFromRequest('featured_image')
                    ->toMediaCollection(News::MEDIA_COLLECTION_FEATURED_IMAGE);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Новость успешно обновлена',
                'data' => $this->transformNewsItem($news->fresh(['media']))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(__METHOD__ . ' - Failed to update news', [
                'news_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Не удалось обновить новость: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified news from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json([
                'success' => false,
                'message' => 'Новость не найдена'
            ], 404);
        }

        try {
            DB::beginTransaction();

            // Delete all media
            $news->clearMediaCollection(News::MEDIA_COLLECTION_FEATURED_IMAGE);
            
            // Delete news
            $news->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Новость успешно удалена'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(__METHOD__ . ' - Failed to delete news', [
                'news_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Не удалось удалить новость'
            ], 500);
        }
    }

    /**
     * Transform news item with media URLs
     */
    private function transformNewsItem(News $news): array
    {
        return [
            'id' => $news->id,
            'title' => $news->title,
            'slug' => $news->slug,
            'content' => $news->content,
            'excerpt' => $news->excerpt,
            'category' => $news->category,
            'category_name' => $news->category_name,
            'is_featured' => $news->is_featured,
            'is_active' => $news->is_active,
            'views_count' => $news->views_count,
            'published_at' => $news->published_at?->toISOString(),
            'formatted_published_date' => $news->formatted_published_date,
            'created_at' => $news->created_at?->toISOString(),
            'updated_at' => $news->updated_at?->toISOString(),
            'featured_image' => [
                'original' => $news->getFeaturedImageUrl(),
                'thumb' => $news->getFeaturedImageUrl('thumb'),
                'preview' => $news->getFeaturedImageUrl('preview'),
                'large' => $news->getFeaturedImageUrl('large'),
            ]
        ];
    }
}
