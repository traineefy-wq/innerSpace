<?php

/*
| Editable landing-page slots (admin console > Site sections).
| `default` is a file under public/template/images used when no override is set.
| Adding a slot here also needs the page to ask SiteMedia for it.
*/
return [
    'slots' => [
        'hero_video' => ['label' => 'Hero background video', 'type' => 'video', 'help' => 'Muted, looping video behind the landing hero. Overrides the built-in video if one exists.'],
        'hero_poster' => ['label' => 'Hero background image', 'type' => 'image', 'default' => 'hero-bg.jpg', 'help' => 'Background of the hero banner. With a video, it shows behind the text until the video plays.'],
        'hero_image' => ['label' => 'Hero image', 'type' => 'image', 'default' => 'hero-image.png', 'help' => 'Shown beside the hero text when no video is set.'],
        'about_1' => ['label' => 'About card 1 (Private & Secure)', 'type' => 'image', 'default' => 'about-us-img-1.jpg', 'help' => 'First image under "About".'],
        'about_2' => ['label' => 'About card 2 (AI-Powered Support)', 'type' => 'image', 'default' => 'about-us-img-2.jpg', 'help' => 'Second image under "About".'],
        'about_3' => ['label' => 'About card 3 (Available 24/7)', 'type' => 'image', 'default' => 'about-us-img-3.jpg', 'help' => 'Third image under "About".'],
        'why_choose_image' => ['label' => 'Why choose us image', 'type' => 'image', 'default' => 'why-choose-image.jpg', 'help' => 'Large image in the "Why choose" section.'],
        'faq_image' => ['label' => 'FAQ image', 'type' => 'image', 'default' => 'faq-image.jpg', 'help' => 'Image beside the FAQ list.'],
    ],

    'limits' => [
        'image_kb' => 5120,
        'video_kb' => 51200,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'video_mimes' => ['mp4', 'webm'],
    ],
];
