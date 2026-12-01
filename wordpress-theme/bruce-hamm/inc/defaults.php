<?php
if (!defined('ABSPATH')) {
    exit;
}

function bruce_hamm_placeholder_texts()
{
    return [
        'Bruce Hamm is a long-time disciple of Ustad Ali Akbar Khan — an accomplished performer and respected teacher in the California Bay Area.',
        'A lifelong journey through North Indian classical music under the guidance of a legendary maestro. Disciple of Ustad Ali Akbar Khan, instructor at Ali Akbar College of Music, and co-founder of Path of Raga.',
        'Performance photos and archival images from decades on stage, including Ali Akbar Khan, Swapan Chaudhuri, Calcutta, Jabalpur, and the Allaudin Khan Festival.',
        'Listen to Morning Ragas, Evening Ragas, Chandranandan, Jogia Kalengra, and other sarod recordings.',
        'Watch concert footage and performances on the Bruce Hamm YouTube channel.',
        'Upcoming concerts and past appearances.',
        'Private instrumental lessons and vocal study in North Indian classical music for sarod, sitar, and other instruments.',
        'Reach out for performances, lessons, or general inquiries.',
    ];
}

function bruce_hamm_default_home_lead()
{
    return 'Bruce Hamm is a long-time disciple of Ustad Ali Akbar Khan — an accomplished performer and respected teacher in the California Bay Area, carrying forward a legacy of nearly five decades.';
}

function bruce_hamm_default_headers()
{
    return [
        'biography' => [
            'eyebrow' => 'Disciple · Performer · Teacher',
            'subtitle' => 'A lifelong journey through North Indian classical music under the guidance of a legendary maestro.',
        ],
        'gallery' => [
            'eyebrow' => 'Moments in Music',
            'subtitle' => 'Performance photos and archival images from decades on stage.',
        ],
        'music' => [
            'eyebrow' => 'Recordings',
            'subtitle' => 'Listen to performances and recordings of North Indian classical Sarod.',
        ],
        'videos' => [
            'eyebrow' => 'On Stage',
            'subtitle' => 'Watch breathtaking performances and concert footage directly from their channels.',
        ],
        'events' => [
            'eyebrow' => 'Live Performances',
            'subtitle' => 'Concerts, appearances, and performances — upcoming and past.',
        ],
        'lessons' => [
            'eyebrow' => 'Study Sarod',
            'subtitle' => 'Bruce teaches anyone willing to dedicate themselves to the art of North Indian classical music.',
        ],
        'contact' => [
            'eyebrow' => 'Get in Touch',
            'subtitle' => 'Reach out for performances, lessons, or general inquiries.',
        ],
    ];
}

function bruce_hamm_default_home_fields()
{
    return [
        'hero_eyebrow' => 'North Indian Classical Music',
        'hero_title_1' => 'The Art of',
        'hero_title_2' => 'Sarod and Sitar',
        'hero_stat_1_value' => '1974',
        'hero_stat_1_label' => 'Began Study',
        'hero_stat_2_value' => '40+',
        'hero_stat_2_label' => 'Years of Mastery',
        'hero_stat_3_value' => '∞',
        'hero_stat_3_label' => 'Legacy Continues',
    ];
}

function bruce_hamm_default_chapters()
{
    return [
        [
            'year' => '1974',
            'heading' => 'Ali Akbar College',
            'text' => 'Bruce Hamm is a disciple of the revered maestro Ustad Ali Akbar Khan. He began studying the sitar and vocal music with Khansahib at Ali Akbar College of Music in 1974. After several years of studying the sitar, Bruce decided to switch his main instrument to the sarod. He pursued a serious and continuous study of classical instrumental and vocal music with his guru over the span of nearly four decades.',
        ],
        [
            'year' => '1981',
            'heading' => 'Formal Discipleship',
            'text' => 'In 1981 he had the honor of tying the thread (Gandha Bandhan) with Khansahib to become a formal disciple. At that time he became an instructor at the Ali Akbar College of Music. He continued as an assistant teacher at the AACM until his guru\'s death in 2009. Bruce was one of a handful of disciples chosen by Khansahib to teach at the AACM after his passing.',
        ],
        [
            'year' => 'Stage',
            'heading' => 'Performances & Collaborations',
            'text' => 'Bruce had the opportunity on multiple occasions to accompany his Guru Ali Akbar Khan onstage. He regularly performs solo concerts throughout the US, Europe and India. He has also had the privilege of performing with many of India\'s leading artists, including Swapan Chaudhuri, Zakir Hussain and Anindo Chatterjee.',
        ],
        [
            'year' => 'Today',
            'heading' => 'Continuing the Legacy',
            'text' => 'Bruce continues his mentor\'s legacy today by teaching anyone who is willing to dedicate themselves to this music. He is co-founder, along with Joanna Mack, of the non-profit organization Path of Raga, which is committed to the preservation of the music of the Maihar Gharana.',
        ],
        [
            'year' => 'Roots',
            'heading' => 'Roots',
            'text' => 'Bruce was born into a musical family and immersed in music from early childhood. His father, Charles Hamm, was a composer and later a famous musicologist. His mother, Helen Hamm, was an opera singer. His younger brother Stu Hamm is a noted bassist. As a child Bruce played piano, trumpet, French horn and guitar. As a teenager he found his true love, Indian Classical Music.',
        ],
    ];
}

function bruce_hamm_default_highlights_text()
{
    return implode("\n", [
        'Disciple of Ustad Ali Akbar Khan',
        'Instructor, Ali Akbar College of Music',
        'Solo concerts across US & India',
        'Founder of <a href="https://pathofraga.org" target="_blank" rel="noopener noreferrer">Path of Raga Foundation</a>',
    ]);
}

function bruce_hamm_default_lesson_paragraphs()
{
    return [
        'Bruce is an experienced teacher and enjoys sharing his knowledge with students of all ages and levels.',
        'He began teaching at the Ali Akbar Khan College in 1982, assisting beginning students with their instruments and helping them understand the compositions. He has taught both vocal and instrumental classes ever since.',
        'He began his studies on Sitar and then switched to Sarode during his time with Khansahib. He is able to teach Classical Hindustani music for Sitar, Sarode, or any other Indian or Western instrument. Khansahib always said you have to sing before you can play, so at least half of Bruce\'s education was an immersion in the vocal tradition — The old dhrupads and khyals collected by Baba Allauddin Khan, and the many beautiful compositions of Khansahib.',
        'Please inquire for availability of private instrumental lessons and vocal lessons.',
    ];
}

function bruce_hamm_default_channel()
{
    return [
        'title' => 'YouTube Channel',
        'text' => 'Watch sarod performances and music from Bruce Hamm on his YouTube channel.',
        'url' => 'https://www.youtube.com/@oobssarode',
        'label' => 'Bruce Hamm on YouTube',
        'image' => 'images/gallery/bruce-portrait.png',
        'alt' => 'Bruce Hamm playing sarod in studio portrait',
    ];
}

function bruce_hamm_default_videos()
{
    return [
        [
            'title' => 'Bruce Hamm performance video',
            'url' => 'https://www.youtube.com/watch?v=_OTR5QUcVR8',
            'start' => 111,
        ],
    ];
}

function bruce_hamm_default_photos($placement)
{
    $all = [
        'gallery' => [
            ['src' => 'images/gallery/bruce-baba-1-cropped.jpg', 'alt' => 'Ali Akbar Khan, Bruce Hamm, and ensemble performing with tabla, sarod, and tanpura', 'layout' => 'wide'],
            ['src' => 'images/gallery/bruce-with-swapan-da.png', 'alt' => 'Bruce Hamm seated with Swapan Chaudhuri', 'layout' => 'standard'],
            ['src' => 'images/gallery/img-3440.jpg', 'alt' => 'Bruce Hamm performing sarod with tabla at an evening concert', 'layout' => 'standard'],
            ['src' => 'images/gallery/bruce-at-ali-akbar-college.jpg', 'alt' => 'Bruce Hamm playing sarod at Ali Akbar College beneath a portrait of Ali Akbar Khan', 'layout' => 'portrait'],
            ['src' => 'images/gallery/sarod-class-80s.jpg', 'alt' => 'Bruce Hamm playing sarod in class in the 1980s, with Ali Akbar Khan and fellow students', 'layout' => 'portrait'],
            ['src' => 'images/gallery/bruce-and-samir.jpg', 'alt' => 'Bruce Hamm performing sarod with Samir on tabla at Chhandayan, Delhi', 'layout' => 'standard'],
            ['src' => 'images/gallery/bruce-2016-calcutta.jpg', 'alt' => 'Bruce Hamm on stage in Calcutta, 2016, holding a rose with his sarod', 'layout' => 'standard'],
            ['src' => 'images/gallery/bruce-with-gregg-johnson.png', 'alt' => 'Bruce Hamm playing sarod with Gregg Johnson on tabla', 'layout' => 'standard'],
            ['src' => 'images/gallery/jabalpur.jpg', 'alt' => 'Bruce Hamm performing sarod with a sitar accompanist in Jabalpur', 'layout' => 'standard'],
            ['src' => 'images/gallery/alladuin-fes-aak.jpg', 'alt' => 'Ali Akbar Khan, Swapan Chaudhuri, and ensemble at the 1st Annual Allaudin Khan Festival, 1991', 'layout' => 'wide'],
        ],
        'home' => [
            ['src' => 'images/homepage-bg/Bruce_2017_GMC.jpg', 'alt' => 'Bruce Hamm with sarod, 2017', 'layout' => 'standard'],
            ['src' => 'images/homepage-bg/Bruce_Kolkata_2019.jpg', 'alt' => 'Bruce Hamm performing in Kolkata, 2019', 'layout' => 'standard'],
            ['src' => 'images/homepage-bg/Bruce_Baba_1.jpg', 'alt' => 'Bruce Hamm performing sarod with tabla and tanpura', 'layout' => 'standard'],
            ['src' => 'images/homepage-bg/Doordharshan_Mix_3.jpg', 'alt' => 'Bruce Hamm performing with ensemble on stage', 'layout' => 'standard'],
        ],
        'lessons' => [
            ['src' => 'images/lessons/student-collage-2026.jpg', 'alt' => 'Collage of Bruce Hamm\'s students performing and studying sarod, sitar, and tabla', 'layout' => 'standard'],
            ['src' => 'images/lessons/class-boys-2019.jpg', 'alt' => 'Group music lesson with students playing sitar and tabla alongside Bruce Hamm and Joanna Mack', 'layout' => 'standard'],
            ['src' => 'images/lessons/group-lesson.jpg', 'alt' => 'Bruce Hamm with a young student beside a portrait of Ustad Ali Akbar Khan', 'layout' => 'standard'],
            ['src' => 'images/lessons/teaching-vedika.jpg', 'alt' => 'Bruce Hamm teaching a student sarod one on one', 'layout' => 'standard'],
        ],
        'biography' => [
            [
                'src' => 'images/gallery/alladuin-fes-aak.jpg',
                'alt' => 'George Ruckert, Peter Van Gelder, Ali Akbar Khan, James Pomerantz, Swapan Chaudhuri, Terence Pease, and Bruce Hamm at the 1st Annual Allaudin Khan Festival, 1991',
                'layout' => 'standard',
                'caption' => 'Left to Right: George Ruckert, Peter Van Gelder, Ali Akbar Khan, James Pomerantz, Swapan Chaudhuri, Terence Pease, Bruce Hamm.<br><em>1st Annual Allaudin Khan Festival, 1991</em>',
                'wide' => false,
            ],
            [
                'src' => 'images/gallery/doordharshan-ensemble.jpg',
                'alt' => 'Ensemble performance on Doordarshan with sarod, tanpura, and tabla',
                'layout' => 'standard',
                'caption' => 'Left to Right: Ali Akbar Khan, Buddhdev Dasgupta, Dhyanesh Khan, Supriyo Banerjee, Bruce Hamm.',
                'wide' => true,
            ],
        ],
    ];

    $photos = isset($all[$placement]) ? $all[$placement] : [];
    foreach ($photos as $index => $photo) {
        $photos[$index] = array_merge([
            'caption' => '',
            'wide' => false,
            'layout' => 'standard',
        ], $photo);
    }

    return $photos;
}

function bruce_hamm_default_photo_titles($placement)
{
    $titles = [
        'gallery' => [
            'Ali Akbar Khan ensemble',
            'With Swapan Chaudhuri',
            'Evening concert',
            'At Ali Akbar College',
            'Sarod class, 1980s',
            'With Samir, Delhi',
            'Calcutta, 2016',
            'With Gregg Johnson',
            'Jabalpur',
            'Allaudin Khan Festival, 1991',
        ],
        'home' => [
            'With sarod, 2017',
            'Kolkata, 2019',
            'Sarod with tabla and tanpura',
            'Ensemble on stage',
        ],
        'lessons' => [
            'Student collage, 2026',
            'Class, 2019',
            'With a young student',
            'Teaching sarod',
        ],
        'biography' => [
            'Allaudin Khan Festival, 1991',
            'Doordarshan ensemble',
        ],
    ];

    return isset($titles[$placement]) ? $titles[$placement] : [];
}

function bruce_hamm_default_albums()
{
    return [
        [
            'title' => 'Morning Ragas',
            'layout' => 'playable',
            'cover' => 'images/morning-ragas-cover.png',
            'cover_alt' => 'Morning Ragas — Bruce Hamm, Sarod; Marcus Wise, Tabla',
            'tracks' => [
                ['title' => 'Rag Jogia Kalengra – Tintal', 'meta' => 'Sarod · Recording', 'audio' => 'audio/1-Audio-Track-6.mp3', 'duration' => ''],
                ['title' => 'Rag Jogia Kalengra – Jhaptal', 'meta' => 'Sarod · Recording', 'audio' => 'audio/2-Audio-Track-11.mp3', 'duration' => ''],
                ['title' => 'Rag Bilaskhani Todi Alap Jor – Slow Tintal', 'meta' => 'Sarod · Recording', 'audio' => 'audio/3-Audio-Track-7.mp3', 'duration' => ''],
            ],
        ],
        [
            'title' => 'Evening Ragas',
            'layout' => 'coming_soon',
            'cover' => 'images/evening-ragas-cover.png',
            'cover_alt' => 'Evening Ragas — Bruce Hamm, Sarod; Ashis Paul, Tabla',
            'tracks' => [
                ['title' => 'Rag Hem Bihag – Alap & Jor', 'meta' => '', 'audio' => '', 'duration' => '22.25'],
                ['title' => 'Rag Hem Bihag – Gats in Tintal', 'meta' => '', 'audio' => '', 'duration' => '18.17'],
                ['title' => 'Rag Bagkauns – Gat in Slow Tintal', 'meta' => '', 'audio' => '', 'duration' => '21.29'],
                ['title' => 'Rag Gawati – Gat in Tintal', 'meta' => '', 'audio' => '', 'duration' => '10.26'],
            ],
        ],
        [
            'title' => 'Other Tracks',
            'layout' => 'other',
            'cover' => '',
            'cover_alt' => '',
            'tracks' => [
                ['title' => 'Chandranadan – Alap', 'meta' => '', 'audio' => 'audio/Chandranandan-Alap-Mono.mp3', 'duration' => ''],
                ['title' => 'Chandranandan – Vilambit Gat w/ Marcus Wise, tabla', 'meta' => '', 'audio' => 'audio/Chandranandan-Vilambit-Tintal_final_mono.mp3', 'duration' => ''],
                ['title' => 'Hindol Hem – Vilambit Gat w/ Pandit Swapan Chaudhuri, tabla', 'meta' => '', 'audio' => 'audio/Hindol-Hem-Vilambit.mp3', 'duration' => ''],
                ['title' => 'Bhoop Mand – Chachar w/ Nikhil Pandya, tabla', 'meta' => '', 'audio' => 'audio/BhoopMand_web_final.mp3', 'duration' => ''],
                ['title' => 'Chandranandan – Fast Gat w/ Marcus Wise, tabla', 'meta' => '', 'audio' => 'audio/Chandranandan-Fast-Gat.mp3', 'duration' => ''],
            ],
        ],
    ];
}
