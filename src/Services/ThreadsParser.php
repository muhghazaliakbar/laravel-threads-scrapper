<?php

namespace Threads\Scraper\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ThreadsParser
{
    /**
     * Normalize a raw Threads item to a predictable array structure.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>|null
     */
    public function parseItem(array $raw, ?string $defaultUsername = null): ?array
    {
        try {
            if (Arr::has($raw, ['id', 'text'])) {
                $createdAt = $raw['created_at'] ?? null;

                return [
                    'id' => (string) ($raw['id'] ?? ''),
                    'username' => $raw['username'] ?? $defaultUsername ?? '',
                    'text' => trim((string) ($raw['text'] ?? '')),
                    'like_count' => (int) ($raw['like_count'] ?? 0),
                    'reply_count' => (int) ($raw['reply_count'] ?? 0),
                    'repost_count' => (int) ($raw['repost_count'] ?? 0),
                    'created_at' => $this->coerceDatetime($createdAt),
                    'url' => (string) ($raw['url'] ?? ''),
                ];
            }

            $post = Arr::get($raw, 'post', []) ?: Arr::get($raw, 'thread', []) ?: $raw;
            $post = is_array($post) ? $post : [];

            $caption = $post['caption'] ?? '';

            if (is_array($caption)) {
                $caption = $caption['text'] ?? '';
            }

            $userObject = $post['user'] ?? [];
            $username = is_array($userObject) ? ($userObject['username'] ?? $defaultUsername ?? '') : ($defaultUsername ?? '');

            $likeCount = $post['like_count'] ?? $post['likes'] ?? 0;
            $replyCount = $post['comment_count'] ?? $post['replies'] ?? 0;
            $repostCount = $post['repost_count'] ?? $post['reposts'] ?? 0;
            $timestamp = $post['taken_at'] ?? $post['timestamp'] ?? $post['created_at'] ?? null;

            return [
                'id' => (string) ($post['id'] ?? $post['pk'] ?? $post['code'] ?? ''),
                'username' => $username,
                'text' => trim((string) $caption),
                'like_count' => (int) ($likeCount ?? 0),
                'reply_count' => (int) ($replyCount ?? 0),
                'repost_count' => (int) ($repostCount ?? 0),
                'created_at' => $this->coerceDatetime($timestamp),
                'url' => (string) ($post['url'] ?? ''),
            ];
        } catch (\Throwable $e) {
            Log::warning('Failed to parse Threads item', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  mixed  $value
     */
    private function coerceDatetime(mixed $value): string
    {
        if (empty($value)) {
            return Carbon::now('UTC')->toAtomString();
        }

        try {
            if (is_numeric($value)) {
                return Carbon::createFromTimestampUTC((float) $value)->toAtomString();
            }

            return Carbon::parse((string) $value)->setTimezone('UTC')->toAtomString();
        } catch (\Throwable) {
            return Carbon::now('UTC')->toAtomString();
        }
    }
}
