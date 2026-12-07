<?php

return [

    'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),

    'gemini_api_key' => env('GEMINI_API_KEY'),

    // Estimates used only to report cost from logged token counts. Update if Google changes pricing.
    'input_usd_per_million' => (float) env('GEMINI_INPUT_USD_PER_MILLION', 0.30),

    'output_usd_per_million' => (float) env('GEMINI_OUTPUT_USD_PER_MILLION', 2.50),

    'ffmpeg' => env('FFMPEG_PATH', 'C:\\ffmpeg\\ffmpeg-9.0.2-essentials_build\\bin\\ffmpeg.exe'),

    'ffprobe' => env('FFPROBE_PATH', 'C:\\ffmpeg\\ffmpeg-9.0.2-essentials_build\\bin\\ffprobe.exe'),

    'node' => env('NODE_BINARY', 'node'),

    'capture_fps' => 15,

    'frame_width' => 1920,

    'frame_height' => 1080,

    'chunk_target' => 10,

    'chunk_max' => 12,

    'max_repairs' => 2,

    'words_per_minute' => 150,

    'crossfade_s' => 0.5,

    'chunk_fade_s' => 0.8,

    'temperature' => 0.6,

];
