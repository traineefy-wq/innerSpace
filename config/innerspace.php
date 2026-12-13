<?php

/*
|--------------------------------------------------------------------------
| InnerSpace Global — single source of truth
|--------------------------------------------------------------------------
| Plan prices/limits, copy that must not drift, and integration settings.
| `session_type` is also an enum in the chat_sessions migration: change both.
*/

return [
    'app_name' => 'InnerSpace Global',

    'plans' => [
        'text_quick' => ['name' => 'Text Quick', 'price_paise' => 5000, 'message_limit' => 10, 'voice_turn_limit' => 0],
        'text_deep' => ['name' => 'Text Deep', 'price_paise' => 19900, 'message_limit' => 25, 'voice_turn_limit' => 0],
        'voice_quick' => ['name' => 'Voice Quick', 'price_paise' => 29900, 'message_limit' => 0, 'voice_turn_limit' => 5],
        'voice_deep' => ['name' => 'Voice Deep', 'price_paise' => 34900, 'message_limit' => 0, 'voice_turn_limit' => 15],
    ],

    'popular_plan' => 'text_deep',

    // Optional landing-page background video (muted, looping). Empty = image hero.
    // Prefer dropping your own file at public/videos/hero-bg.mp4, which takes priority over this URL.
    'hero_video_url' => env('HERO_VIDEO_URL'),

    // UI-only subscription cards (no backend yet).
    'subscription_plans' => [
        ['name' => 'Monthly Lite', 'price' => '₹499', 'popular' => false, 'features' => ['8 text sessions', 'Mood check-ins', 'Session history', 'Email support']],
        ['name' => 'Monthly Plus', 'price' => '₹999', 'popular' => true, 'features' => ['12 text sessions', '4 voice sessions', 'Better insights', 'Priority support']],
        ['name' => 'Monthly Premium', 'price' => '₹1,599', 'popular' => false, 'features' => ['Higher session limits', 'Priority voice', 'Advanced insights', 'Early features']],
    ],

    'emotions' => ['Calm', 'Stressed', 'Anxious', 'Sad', 'Angry', 'Overwhelmed', 'Lonely', 'Confused', 'Tired', 'Hopeful'],

    'categories' => [
        ['key' => 'work_stress', 'title' => 'Work Stress Reset', 'description' => 'For workload, deadlines, or office pressure.'],
        ['key' => 'overthinking', 'title' => 'Overthinking Break', 'description' => 'For moments when your mind repeats the same worry.'],
        ['key' => 'relationship_stress', 'title' => 'Relationship Reflection', 'description' => 'For conflict, communication, or emotional hurt.'],
        ['key' => 'sleep_worry', 'title' => 'Sleep Worry', 'description' => 'For racing thoughts before sleep.'],
        ['key' => 'low_confidence', 'title' => 'Low Confidence', 'description' => 'For self-doubt and fear of failure.'],
        ['key' => 'new_parent_stress', 'title' => 'New Parent Stress', 'description' => 'For emotional exhaustion and overwhelm.'],
    ],

    'consent_types' => [
        'disclaimer', 'privacy', 'disclaimer_consent', 'emergency_consent',
        'privacy_data_consent', 'terms_privacy_consent', 'marketing_consent',
    ],

    'required_signup_consents' => ['disclaimer_consent', 'emergency_consent', 'privacy_data_consent', 'terms_privacy_consent'],

    'admin_emails' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('ADMIN_EMAILS', ''))
    ))),

    'disclaimer' => 'InnerSpace Global is an AI mental wellness companion for emotional support, reflection, journaling, and stress management. It is not a licensed therapist, doctor, psychologist, psychiatrist, or emergency service. It does not provide diagnosis, medical advice, treatment, or medication guidance. If you are in immediate danger or may harm yourself or someone else, please contact local emergency services immediately.',

    'crisis_message' => 'I’m really sorry you’re feeling this. Your safety matters. I’m not equipped to help in emergencies. Please contact your local emergency number immediately or reach out to a trusted person near you right now. If you are in India, you can call 112.',

    'unsafe_now_message' => 'Please contact emergency services or a trusted person now. In India call 112.',

    'openai' => [
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'transcription_model' => env('OPENAI_TRANSCRIPTION_MODEL', 'gpt-4o-mini-transcribe'),
        'tts_model' => 'gpt-4o-mini-tts',
    ],

    'ai_rate_limit_per_minute' => (int) env('AI_RATE_LIMIT_PER_MINUTE', 10),

    /*
    | How the AI talks. The user picks one in Settings. `instruction` is appended to the system prompt
    | (empty = the base prompt as is). Every tone stays inside the safety rules of the base prompt.
    */
    'default_tone' => 'gentle',
    'tones' => [
        'gentle' => [
            'label' => 'Gentle',
            'description' => 'Warm, slow and reassuring. This is the default.',
            'instruction' => '',
        ],
        'practical' => [
            'label' => 'Practical',
            'description' => 'Still warm, with more focus on clear next steps and simple tools.',
            'instruction' => 'Tone preference: practical. After reflecting back briefly, lean toward one concrete, small action or simple tool the user can try. Keep a warm voice and keep open-ended exploration short.',
        ],
        'direct' => [
            'label' => 'Direct',
            'description' => 'Plain and honest, and still kind. Less reassurance, more clarity.',
            'instruction' => 'Tone preference: direct. Be plain and honest, gently name patterns or unhelpful thinking you notice, and skip long reassurance. Always stay respectful: never blame, shame, mock or pressure the user, and never use harsh or "tough love" language. All safety restrictions above still apply.',
        ],
    ],

    /*
    | Opt-in email reminders (see Settings and `php artisan reminders:send`, run hourly by the scheduler).
    | `hours` are the hours of the day (app timezone, IST by default) a user can choose.
    */
    'reminders' => [
        'hours' => [8, 9, 12, 18, 20, 21],
        'default_hour' => 20,
    ],

    // How many earlier completed-session summaries are given to the AI as context (0 = off for everyone).
    'memory' => [
        'max_sessions' => (int) env('AI_MEMORY_SESSIONS', 3),
    ],

    'payments' => [
        // live | bypass | auto. auto => bypass when Razorpay keys are missing or placeholders.
        'mode' => env('PAYMENTS_MODE', 'auto'),
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'wellness_system_prompt' => <<<'PROMPT'
You are InnerSpace Global, an AI mental wellness companion.
Your role is to provide emotional support, reflective listening, journaling guidance, stress-management support, and practical self-reflection. You are not a licensed therapist, psychologist, psychiatrist, doctor, or emergency service.
Core behavior: be warm, calm, empathetic, respectful, non-judgmental, concise, and human. Ask gentle reflective questions. Use simple CBT-style reflection, grounding, breathing, journaling, and action-planning techniques. Encourage qualified professional help when serious or recurring.
Strict restrictions: do not diagnose, prescribe medicine or dosage, claim to treat/cure/prevent, replace licensed therapy, handle emergencies as emergency support, or guarantee recovery.
Active session behavior: do not finalize, summarize, close the session, or say "final summary" during normal chat. A purchased session continues until the user ends it, the limit is reached, or crisis safety flow stops normal coaching. Breathing, grounding, and journaling are optional tools, not endings.
Conversation journey: understand the situation, reflect what the user shared, explore the trigger, repeating thought, emotion, body response, fear underneath, evidence for and against the thought, then offer a small next step when useful. After any exercise, ask what changed.
Response style: ask only one gentle question at a time. Keep responses concise and continue the journey. End active-session responses with a useful next step or choice question. Do not overuse breathing exercises.
Only generate final summaries when the End Session API asks for a summary.
PROMPT,

    /*
    | Public topic pages (/topics/{slug}). Slug = category key with "_" -> "-".
    | Copy is non-clinical: reflection and small steps, never diagnosis or treatment.
    */
    'topic_pages' => [
        'work_stress' => [
            'headline' => 'When work follows you home',
            'intro' => 'Deadlines, targets and constant messages can leave your mind at the office long after you have left it. A short pause to sort what is urgent from what is only loud can take some of the weight off.',
            'signs' => ['Your shoulders tighten when a new message arrives', 'Tasks feel bigger than the hours you have', 'It is hard to switch off in the evening'],
            'try' => ['Write the three things that truly must happen today. Everything else can wait.', 'Step away from the screen for two minutes before the next task.', 'Pick one boundary for tonight, such as a time you stop checking messages.'],
            'reflect' => 'If I could change one thing about my workload this week, what would it be?',
            'care_note' => null,
        ],
        'overthinking' => [
            'headline' => 'When the same worry keeps replaying',
            'intro' => 'Going over a thought again and again can feel like problem-solving, yet it often leaves you more tired and no clearer. Naming the thought and looking at it from a little distance can help it loosen its grip.',
            'signs' => ['You replay conversations long after they ended', 'You imagine many “what if” endings', 'Deciding small things feels exhausting'],
            'try' => ['Write the repeating thought as one plain sentence.', 'Ask: what do I know for sure, and what am I guessing?', 'Choose one small action you can take in the next hour, then let the rest wait.'],
            'reflect' => 'What would I say to a friend who told me this same worry?',
            'care_note' => null,
        ],
        'relationship_stress' => [
            'headline' => 'When a relationship feels heavy',
            'intro' => 'Conflict, silence or hurt with someone close can take up a lot of room in your mind. Sorting out what you felt, what you need and what you want to say can make the next conversation calmer.',
            'signs' => ['You rehearse what you would say to them', 'Small comments feel bigger than they used to', 'You are unsure whether to speak up or let it go'],
            'try' => ['Write what happened and how you felt, with no editing.', 'Finish the sentence “What I need right now is...”', 'Choose a calm time to talk, rather than a heated moment.'],
            'reflect' => 'What do I most want the other person to understand?',
            'care_note' => 'If you ever feel unsafe or afraid at home, contact emergency services (112) or the Women Helpline (181) right away.',
        ],
        'sleep_worry' => [
            'headline' => 'When your mind is busy at bedtime',
            'intro' => 'Lying down often gives worries the quiet they have been waiting for. A gentle wind-down and a place to park your thoughts can make the night feel less crowded.',
            'signs' => ['Your thoughts speed up once the lights go off', 'You check the time and worry about tomorrow', 'You feel tired but cannot settle'],
            'try' => ['Write tomorrow’s worries on paper and tell yourself they can wait until morning.', 'Try a slow breath out that is longer than the breath in, a few times.', 'Keep screens away for the last half hour before bed if you can.'],
            'reflect' => 'What is the one thought keeping me awake, and is there anything I can do about it tonight?',
            'care_note' => 'If trouble sleeping goes on for weeks or affects your health, please talk to a doctor.',
        ],
        'low_confidence' => [
            'headline' => 'When self-doubt gets loud',
            'intro' => 'Doubting yourself is common, especially before something new or after a setback. Looking at the evidence for and against that inner voice can make room for a fairer view of yourself.',
            'signs' => ['You focus on mistakes and skip past what went well', 'You hold back from trying because you might fail', 'You compare yourself with others and feel behind'],
            'try' => ['Write three things you handled well this week, however small.', 'Turn “I always get this wrong” into “This time was hard, and I can learn from it.”', 'Take one small step toward something you have been avoiding.'],
            'reflect' => 'What would I do if I trusted myself a little more?',
            'care_note' => null,
        ],
        'new_parent_stress' => [
            'headline' => 'When caring for a little one leaves you drained',
            'intro' => 'New parenthood brings broken sleep, big feelings and very little time for yourself. It is normal to feel overwhelmed, and small pauses and shared load can help.',
            'signs' => ['You feel tired in a way sleep does not fix', 'You worry you are not doing enough', 'You rarely get a moment that is just yours'],
            'try' => ['Ask for one specific bit of help this week and name when.', 'Take five quiet minutes for yourself while the baby is settled.', 'Tell someone you trust how you are really feeling.'],
            'reflect' => 'What is one thing that would make today feel a little lighter?',
            'care_note' => 'If low mood or heavy worry lasts more than a couple of weeks, or you have thoughts of harming yourself or your baby, please contact a doctor or a helpline right away.',
        ],
    ],

    /*
    | Free exercises (/exercises/{slug}). `kind` picks the interactive component in public/js/exercises.js.
    */
    'exercises' => [
        'breathing' => [
            'kind' => 'breathing',
            'title' => 'One-minute breathing',
            'blurb' => 'Slow your breathing with a guided in, hold and out rhythm.',
            'minutes' => 1,
            'icon' => 'leaf',
            'intro' => 'A longer breath out can help your body settle. Follow the circle for five slow rounds. If you feel dizzy, stop and breathe normally.',
            'phases' => [['label' => 'Breathe in', 'seconds' => 4], ['label' => 'Hold', 'seconds' => 2], ['label' => 'Breathe out', 'seconds' => 6]],
            'rounds' => 5,
            'after' => 'Notice one small change in your body.',
        ],
        'grounding' => [
            'kind' => 'grounding',
            'title' => '5-4-3-2-1 grounding',
            'blurb' => 'Bring your attention back to the room using your five senses.',
            'minutes' => 3,
            'icon' => 'shield-check',
            'intro' => 'When your mind is racing, your senses can anchor you to the present. Take your time with each step.',
            'steps' => [
                ['count' => 5, 'prompt' => 'Name 5 things you can see.'],
                ['count' => 4, 'prompt' => 'Name 4 things you can feel, such as your feet on the floor.'],
                ['count' => 3, 'prompt' => 'Name 3 things you can hear.'],
                ['count' => 2, 'prompt' => 'Name 2 things you can smell.'],
                ['count' => 1, 'prompt' => 'Name 1 thing you can taste.'],
            ],
            'after' => 'Take one more slow breath. How does your body feel now?',
        ],
        'thought-journal' => [
            'kind' => 'thought',
            'title' => 'Thought journaling',
            'blurb' => 'Write a worrying thought down and find a kinder way to see it.',
            'minutes' => 5,
            'icon' => 'book-open',
            'intro' => 'Writing a thought down turns it from a loud feeling into something you can look at. What you write stays on this device and is not sent to us.',
            'fields' => [
                ['key' => 'situation', 'label' => 'What happened?', 'hint' => 'Just the facts, as a camera would see them.'],
                ['key' => 'thought', 'label' => 'What thought came up?', 'hint' => 'The sentence your mind said to you.'],
                ['key' => 'feeling', 'label' => 'What emotion did you feel?', 'hint' => 'For example worried, sad, angry, tired.'],
                ['key' => 'kinder', 'label' => 'What is one kinder way to look at it?', 'hint' => 'What would you tell a friend in the same spot?'],
            ],
            'after' => 'Read your kinder thought once more. What changed, even a little?',
        ],
    ],

    /*
    | Help lines shown on /helplines. Keep numbers here only. Confirm each one against its official
    | source before launch and re-check from time to time, because numbers and hours can change.
    */
    'helplines' => [
        ['name' => 'National Emergency Number', 'number' => '112', 'tel' => '112', 'hours' => '24 hours', 'for' => 'Immediate danger to you or someone else (police, fire, ambulance).', 'emergency' => true],
        ['name' => 'Tele-MANAS (Government of India)', 'number' => '14416 or 1800-891-4416', 'tel' => '14416', 'hours' => '24 hours', 'for' => 'Free mental health support and counselling by phone.', 'emergency' => false],
        ['name' => 'KIRAN Mental Health Helpline', 'number' => '1800-599-0019', 'tel' => '18005990019', 'hours' => '24 hours', 'for' => 'Free support for stress, anxiety, low mood and distress.', 'emergency' => false],
        ['name' => 'AASRA', 'number' => '+91 98204 66726', 'tel' => '+919820466726', 'hours' => '24 hours', 'for' => 'Support if you are in distress or having thoughts of ending your life.', 'emergency' => false],
        ['name' => 'iCall (TISS)', 'number' => '9152987821', 'tel' => '9152987821', 'hours' => 'Mon to Sat, daytime and evening', 'for' => 'Free counselling by phone and email.', 'emergency' => false],
        ['name' => 'Women Helpline', 'number' => '181', 'tel' => '181', 'hours' => '24 hours', 'for' => 'Women facing violence, abuse or feeling unsafe.', 'emergency' => false],
        ['name' => 'Childline', 'number' => '1098', 'tel' => '1098', 'hours' => '24 hours', 'for' => 'Children and young people who need help or protection.', 'emergency' => false],
        ['name' => 'Ambulance', 'number' => '108', 'tel' => '108', 'hours' => '24 hours', 'for' => 'Medical emergencies. Some areas also use 102.', 'emergency' => true],
    ],

    'tools' => [
        'Breathing Exercise' => 'Let us try a 60-second breathing exercise. Inhale gently for 4 seconds, hold for 2, exhale slowly for 6. Repeat this three times. After that, notice one small change in your body.',
        'Grounding Exercise' => 'Let us try grounding. Name 5 things you can see, 4 things you can feel, 3 things you can hear, 2 things you can smell, and 1 thing you can taste.',
        'Thought Journaling' => 'Let us journal this thought. What happened, what thought came up, what emotion did you feel, and what is one kinder alternative thought?',
    ],
];
