<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeDownloadController extends Controller
{
public function getVideoInfo(Request $request)
{
    try {
        $request->validate([
            'url' => 'required|url'
        ]);
        
        $url = $request->input('url');
        
        // Extract video ID
        preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url, $matches);
        $videoId = $matches[1] ?? null;
        
        if (!$videoId) {
            return response()->json([
                'success' => false,
                'error' => 'Could not extract video ID from URL'
            ]);
        }
        
        // Get video info using oEmbed
        $oembedUrl = "https://www.youtube.com/oembed?url=https://www.youtube.com/watch?v={$videoId}&format=json";
        $response = Http::get($oembedUrl);
        
        if ($response->successful()) {
            $data = $response->json();
            $title = $data['title'] ?? 'YouTube Video';
            $uploader = $data['author_name'] ?? 'YouTube';
        } else {
            // Fallback to page title
            $pageUrl = "https://www.youtube.com/watch?v={$videoId}";
            $pageResponse = Http::get($pageUrl);
            if ($pageResponse->successful()) {
                preg_match('/<title>(.*?)<\/title>/', $pageResponse->body(), $matches);
                $title = $matches[1] ?? 'YouTube Video';
                $title = str_replace(' - YouTube', '', $title);
            } else {
                $title = 'YouTube Video';
            }
            $uploader = 'YouTube Channel';
        }
        
        $thumbnail = "https://img.youtube.com/vi/{$videoId}/maxresdefault.jpg";
        
        // Check if thumbnail exists
        $ch = curl_init($thumbnail);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            $thumbnail = "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg";
        }
        
        // Available formats with file sizes
        $videoFormats = [
            ['format_id' => '18', 'resolution' => '360p', 'ext' => 'mp4', 'file_size' => '~15.5 MB'],
            ['format_id' => '22', 'resolution' => '720p', 'ext' => 'mp4', 'file_size' => '~32.5 MB'],
            ['format_id' => '37', 'resolution' => '1080p', 'ext' => 'mp4', 'file_size' => '~65.8 MB'],
        ];
        
        $audioFormats = [
            ['format_id' => '140', 'bitrate' => '128kbps', 'ext' => 'm4a', 'file_size' => '~4.2 MB'],
            ['format_id' => '251', 'bitrate' => '160kbps', 'ext' => 'webm', 'file_size' => '~5.8 MB'],
        ];
        
        return response()->json([
            'success' => true,
            'data' => [
                'title' => $title,
                'uploader' => $uploader,
                'duration' => 0,
                'thumbnail' => $thumbnail,
                'video_formats' => $videoFormats,
                'audio_formats' => $audioFormats
            ]
        ]);
        
    } catch (\Exception $e) {
        Log::error('YouTube Info Error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}
}