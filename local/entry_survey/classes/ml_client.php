<?php
// This file is part of Moodle - http://moodle.org/
//
// ML API Connector - Connects Entry Survey to Recommender API

defined('MOODLE_INTERNAL') || die();

/**
 * Configuration for ML Recommender API
 */
class local_entry_survey_ml_config
{
    /** @var string API base URL */
    public static $api_url = 'http://localhost:8001';

    /** @var int Connection timeout in seconds */
    public static $timeout = 10;

    /** @var bool Enable ML recommendations */
    public static $enabled = true;
}

/**
 * ML API Client for Course Recommendations
 */
class local_entry_survey_ml_client
{

    /** @var string API base URL */
    private $api_url;

    /** @var int Timeout */
    private $timeout;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->api_url = local_entry_survey_ml_config::$api_url;
        $this->timeout = local_entry_survey_ml_config::$timeout;
    }

    /**
     * Check if ML API is available
     * 
     * @return bool True if API is healthy
     */
    public function is_available()
    {
        try {
            $response = $this->make_request('GET', '/api/health');
            return isset($response['status']) && $response['status'] === 'healthy';
        } catch (Exception $e) {
            debugging('ML API health check failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Get course recommendations from ML API
     * 
     * @param object $responses Survey responses object
     * @return array|false Recommendations array or false on failure
     */
    public function get_recommendations($responses)
    {
        if (!local_entry_survey_ml_config::$enabled) {
            return false;
        }

        // Prepare request payload
        $payload = array(
            'grade_level' => (int) $responses->grade_level,
            'learning_goal' => $responses->learning_goal,
            'time_budget' => (int) $responses->time_budget,
            'dominant_subject' => $responses->dominant_subject,
            'problem_solving' => $responses->problem_solving,
            'tech_literacy' => (int) $responses->tech_literacy,
            'memory_type' => $responses->memory_type,
            'career_interest' => $responses->career_interest,
            'hobby_cluster' => $responses->hobby_cluster,
            'learning_style' => $responses->learning_style,
            'user_id' => (int) $responses->userid
        );

        try {
            $response = $this->make_request('POST', '/api/recommend', $payload);

            if (isset($response['success']) && $response['success'] === true) {
                return $response;
            }

            debugging('ML API returned error: ' . json_encode($response), DEBUG_DEVELOPER);
            return false;

        } catch (Exception $e) {
            debugging('ML API request failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Make HTTP request to ML API
     * 
     * @param string $method HTTP method (GET, POST)
     * @param string $endpoint API endpoint
     * @param array $data Request data for POST
     * @return array Response data
     */
    private function make_request($method, $endpoint, $data = null)
    {
        $url = $this->api_url . $endpoint;

        $options = array(
            'http' => array(
                'method' => $method,
                'timeout' => $this->timeout,
                'header' => array(
                    'Content-Type: application/json',
                    'Accept: application/json'
                ),
                'ignore_errors' => true
            )
        );

        if ($method === 'POST' && $data !== null) {
            $options['http']['content'] = json_encode($data);
        }

        $context = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new Exception('Failed to connect to ML API at ' . $url);
        }

        $decoded = json_decode($response, true);

        if ($decoded === null) {
            throw new Exception('Invalid JSON response from ML API');
        }

        return $decoded;
    }

    /**
     * Convert ML API response to format compatible with existing recommendation function
     * 
     * @param array $ml_response Response from ML API
     * @return array Scores in format expected by existing code
     */
    public function convert_to_scores($ml_response)
    {
        $scores = array();

        if (isset($ml_response['recommendations'])) {
            foreach ($ml_response['recommendations'] as $rec) {
                $scores[$rec['course_code']] = $rec['score'];
            }
        }

        // Sort by score descending
        arsort($scores);

        return $scores;
    }
}


/**
 * Get full ML response including profile
 * 
 * @param object $responses Survey response object
 * @return array|false Full ML response or false
 */
function local_entry_survey_get_ml_full_response($responses)
{
    $client = new local_entry_survey_ml_client();

    if (!$client->is_available()) {
        return false;
    }

    return $client->get_recommendations($responses);
}
