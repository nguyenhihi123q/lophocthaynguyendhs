<?php
// Export Course Structure for Recommender API
// Output: recommender_api/data/course_data.json

define('CLI_SCRIPT', true);
require(__DIR__ . '/config.php');
require_once($CFG->libdir . '/clilib.php');

// Output path
$outputPath = $CFG->dirroot . '/../recommender_api/data/course_data.json';

echo "Exporting Course Data for AI Recommender...\n";

try {
    // 1. Get Course ID (Assuming ID 3 as per context)
    $courseId = 3; // Hardcoded based on previous context, can be dynamic
    
    // 2. Fetch all visible activities
    $sql = "
        SELECT cm.id, cm.module, m.name as modname, cm.instance
        FROM {course_modules} cm
        JOIN {modules} m ON cm.module = m.id
        WHERE cm.course = :courseid AND cm.visible = 1
        ORDER BY cm.id
    ";
    
    $modules = $DB->get_records_sql($sql, ['courseid' => $courseId]);
    
    $courseData = [];
    $total_tags = 0;
    
    foreach ($modules as $cm) {
        // Get generic name if possible
        $modinfo = get_fast_modinfo($courseId);
        $cm_obj = $modinfo->get_cm($cm->id);
        
        if (!$cm_obj) continue;
        
        // Skip labels/folders if needed, but let's keep Page/Quiz/Assignment/Resource/Url
        if (in_array($cm->modname, ['label', 'folder', 'forum'])) {
             // Maybe skip forum/label for recommendation path?
             // Let's keep them if they have tags, otherwise skip.
        }

        // Get Tags
        $tags = core_tag_tag::get_item_tags('core', 'course_modules', $cm->id);
        $tag_names = [];
        foreach ($tags as $tag) {
            $tag_names[] = $tag->name; // standardized name
        }
        
        $total_tags += count($tag_names);
        
        // Build Record
        $item = [
            'id' => (int)$cm->id,
            'title' => $cm_obj->name,
            'type' => $cm->modname,
            'tags' => $tag_names,
            'url' => $cm_obj->url ? $cm_obj->url->out(false) : '',
            'section' => $cm_obj->sectionnum 
        ];
        
        $courseData[] = $item;
    }
    
    // 3. Save to JSON
    $json = json_encode($courseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    file_put_contents($outputPath, $json);
    
    echo "Success! Exported " . count($courseData) . " items to:\n$outputPath\n";
    echo "Total Tags Found: $total_tags\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
