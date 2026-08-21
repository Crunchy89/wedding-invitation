<?php

if (! function_exists('demo_image')) {
    /**
     * Public URL for a bundled marketing / template-demo image.
     * Files live in public/image/demo/{id}.jpg
     */
    function demo_image(string $id): string
    {
        $id = preg_replace('/\D+/', '', $id) ?? '';

        return base_url('image/demo/' . $id . '.jpg');
    }
}
