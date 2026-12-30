<?php

/**
 * The site's original portfolio content. It is copied into the database once, by
 * admin setup, and is what the site shows until a database is configured.
 * After setup, edit content at /admin: changes here have no effect.
 */

return [
    // Work page tiles, in page order. Photos per project are in work-data.php.
    'grid' => [
        ['project' => 'silvassa', 'title' => 'Silvassa', 'image' => 'assets/img/work/images_sorted/silvassa/silvassa81.jpg'],
        ['project' => 'pune', 'title' => 'Pune', 'image' => 'assets/img/work/images_sorted/pune/pune11.jpg'],
        ['project' => 'karjat', 'title' => 'Karjat', 'image' => 'assets/img/work/images_sorted/karjat/73.jpg'],
        ['film' => 'https://drive.google.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/preview', 'title' => 'Wedding film 1', 'image' => 'assets/vids/1920/wedding-1.png'],
        ['project' => 'sahara-star', 'title' => 'Sahara Star', 'image' => 'assets/img/work/images_sorted/sahara-star/16.jpg'],
        ['project' => 'goa', 'title' => 'Goa', 'image' => 'assets/img/work/images_sorted/goa/8.jpg'],
        ['project' => 'dubai', 'title' => 'Dubai', 'image' => 'assets/img/work/images_sorted/dubai/20.jpg'],
        ['film' => 'https://drive.google.com/file/d/1NKbOuSgVn6TR3zVRWEKK6j6dOIwx7BYd/preview', 'title' => 'Wedding film 2', 'image' => 'assets/vids/1920/wedding-2.jpg'],
        ['project' => 'kerela', 'title' => 'Kerela', 'image' => 'assets/img/work/images_sorted/kerela/53.png'],
        ['film' => 'https://drive.google.com/file/d/1ncO5OEOsEZXFjRKKc8wDwdyNllL6VYH9/preview', 'title' => 'Wedding film 3', 'image' => 'assets/vids/1920/wedding-3.jpg'],
        ['project' => 'jawai', 'title' => 'Jawai', 'image' => 'assets/img/work/images_sorted/jawai/RAJ06787 copy.jpg'],
        ['film' => 'https://drive.google.com/file/d/1SNXzdlm-VM0VZjsYnqiGkpWO1ejjF4da/preview', 'title' => 'Jawai film', 'image' => 'assets/vids/1920/jawai.png'],
        ['project' => 'vapi', 'title' => 'Vapi', 'image' => 'assets/img/work/images_sorted/vapi/58.jpg'],
        ['film' => 'https://drive.google.com/file/d/1QUMBuQVoHuXiVErfpMQXtcy95KOBcqqI/preview', 'title' => 'Vapi film', 'image' => 'assets/vids/1920/vapi.jpg'],
        ['film' => 'https://drive.google.com/file/d/1RB297On03zLHN3o8CkEYs-2jRFR4DDJR/preview', 'title' => 'Wedding film 4', 'image' => 'assets/vids/1920/wedding-4.jpg'],
        ['film' => 'https://drive.google.com/file/d/1KaF4N9JAOeOoxQvJBsDudzMuOaBGd1YU/preview', 'title' => 'Wedding film 6', 'image' => 'assets/vids/1920/wedding-6.jpg'],
        ['film' => 'https://drive.google.com/file/d/1ixRAV1gZ4Zq7hsL8GtqwoZKNKQlbjDRk/preview', 'title' => 'Wedding film 7', 'image' => 'assets/vids/1920/wedding-7.jpg'],
        ['film' => 'https://drive.google.com/file/d/1w5aCSJ53yZs4aWp-OF3wtu2F8erz2AAP/preview', 'title' => 'Wedding film 8', 'image' => 'assets/vids/1920/wedding-8.jpg'],
        ['project' => 'satara', 'title' => 'Satara', 'image' => 'assets/img/work/images_sorted/satara/29.jpg'],
        ['project' => 'location-hub-1', 'title' => 'Location Hub', 'image' => 'assets/img/work/images_sorted/location-hub-1/11.jpg'],
        ['project' => 'location-hub-2', 'title' => 'Location Hub', 'image' => 'assets/img/work/images_sorted/location-hub-2/36.jpg'],
        ['project' => 'satara-sangam-mahuli', 'title' => 'Satara Sangam Mahuli', 'image' => 'assets/img/work/images_sorted/satara-sangam-mahuli/ssm9.jpg'],
        ['film' => 'https://drive.google.com/file/d/14mP0FKPcUz0my1oEUYVKskmmcmM7bdk3/preview', 'title' => 'Wedding film 5', 'image' => 'assets/vids/1920/wedding-5.jpg'],
        ['film' => 'https://drive.google.com/file/d/1IYuRaw6bM-TImubXrqgjL0nrRrp2tSxn/preview', 'title' => 'New film 1', 'image' => 'assets/vids/1920/new-video-1.png'],
        ['film' => 'https://drive.google.com/file/d/1YoRn9IqiYZfLeEA2kkAMsw-HZxlC9Y1-/preview', 'title' => 'New film 3', 'image' => 'assets/vids/1920/new-video-3.png'],
        ['film' => 'https://drive.google.com/file/d/1B1UW_G8MaoZ1ClIPQqcp65uYqDWZ0TjN/preview', 'title' => 'New film 2', 'image' => 'assets/vids/1920/new-video-2.png'],
    ],

    // Work page "Featured Films": film link => looping preview clip (.mp4 and .webm).
    'featured' => [
        'https://drive.google.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/preview' => 'assets/vids/1920/wedding-1',
        'https://drive.google.com/file/d/1NKbOuSgVn6TR3zVRWEKK6j6dOIwx7BYd/preview' => 'assets/vids/1920/wedding-2',
        'https://drive.google.com/file/d/1ncO5OEOsEZXFjRKKc8wDwdyNllL6VYH9/preview' => 'assets/vids/1920/wedding-3',
        'https://drive.google.com/file/d/1RB297On03zLHN3o8CkEYs-2jRFR4DDJR/preview' => 'assets/vids/1920/wedding-4',
    ],

    // Homepage work preview: project => picture.
    'home' => [
        'pune' => 'assets/img/work/images_sorted/pune/pune11.jpg',
        'silvassa' => 'assets/img/work/images_sorted/silvassa/silvassa74.jpg',
        'sahara-star' => 'assets/img/work/images_sorted/sahara-star/15.jpg',
        'vapi' => 'assets/img/work/images_sorted/vapi/new4.jpg',
        'jawai' => 'assets/img/work/images_sorted/jawai/RAJ06787 copy.jpg',
    ],
];
