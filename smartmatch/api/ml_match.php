<?php
/**
 * ML Matching API - Calls Python ML model
 */

class MLMatcher {
    private $python_path = 'python';
    private $script_path;
    
    public function __construct() {
        // Detect Python path
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $paths = ['C:\\Python39\\python.exe', 'C:\\Python310\\python.exe', 'C:\\Python311\\python.exe', 'python'];
            foreach ($paths as $p) {
                if (file_exists($p) || $p == 'python') {
                    $this->python_path = $p;
                    break;
                }
            }
        } else {
            $this->python_path = 'python3';
        }
        $this->script_path = __DIR__ . '/../python/model.py';
    }
    
    public function predictMatch($student_id, $opportunity_id) {
        global $pdo;
        
        // Check cache
        $stmt = $pdo->prepare("SELECT ml_match_score FROM applications WHERE student_id=? AND opportunity_id=?");
        $stmt->execute([$student_id, $opportunity_id]);
        $cached = $stmt->fetch();
        if ($cached && $cached['ml_match_score'] !== null) {
            return $cached['ml_match_score'];
        }
        
        // Call Python
        $command = sprintf(
            '"%s" "%s" predict %d %d 2>&1',
            $this->python_path,
            str_replace('/', '\\', $this->script_path),
            (int)$student_id,
            (int)$opportunity_id
        );
        
        $output = shell_exec($command);
        $result = json_decode($output, true);
        
        if ($result && isset($result['match_score'])) {
            return $result['match_score'];
        }
        
        return $this->fallbackMatch($student_id, $opportunity_id);
    }
    
    public function getMatchFeedback($student_id, $opportunity_id) {
        $command = sprintf(
            '"%s" "%s" feedback %d %d 2>&1',
            $this->python_path,
            str_replace('/', '\\', $this->script_path),
            (int)$student_id,
            (int)$opportunity_id
        );
        
        $output = shell_exec($command);
        $result = json_decode($output, true);
        
        if ($result && isset($result['has_feedback'])) {
            return $result;
        }
        
        return $this->fallbackFeedback($student_id, $opportunity_id);
    }
    
    public function recommendSkills($student_id) {
        $command = sprintf(
            '"%s" "%s" recommend %d 2>&1',
            $this->python_path,
            str_replace('/', '\\', $this->script_path),
            (int)$student_id
        );
        
        $output = shell_exec($command);
        $result = json_decode($output, true);
        
        if ($result && isset($result['recommendations']) && count($result['recommendations']) > 0) {
            return $result['recommendations'];
        }
        
        return $this->fallbackRecommendations($student_id);
    }
    
    private function fallbackMatch($student_id, $opportunity_id) {
        global $pdo;
        
        $stmt = $pdo->prepare("SELECT skill_id FROM student_skills WHERE student_id=?");
        $stmt->execute([$student_id]);
        $student_skills = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt = $pdo->prepare("SELECT skill_id FROM opportunity_skills WHERE opportunity_id=?");
        $stmt->execute([$opportunity_id]);
        $required_skills = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($required_skills)) return 50;
        
        $matches = count(array_intersect($student_skills, $required_skills));
        return round(($matches / count($required_skills)) * 100);
    }
    
    private function fallbackFeedback($student_id, $opportunity_id) {
        global $pdo;
        
        // Get student skills
        $stmt = $pdo->prepare("
            SELECT sk.skill_name 
            FROM student_skills ss 
            JOIN skills sk ON ss.skill_id = sk.skill_id 
            WHERE ss.student_id = ?
        ");
        $stmt->execute([$student_id]);
        $student_skills = array_column($stmt->fetchAll(), 'skill_name');
        
        // Get required skills
        $stmt = $pdo->prepare("
            SELECT sk.skill_name 
            FROM opportunity_skills os 
            JOIN skills sk ON os.skill_id = sk.skill_id 
            WHERE os.opportunity_id = ?
        ");
        $stmt->execute([$opportunity_id]);
        $required_skills = array_column($stmt->fetchAll(), 'skill_name');
        
        // Get student course
        $stmt = $pdo->prepare("SELECT course FROM students WHERE student_id=?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        // Get opportunity details
        $stmt = $pdo->prepare("
            SELECT o.title, e.company_name 
            FROM opportunities o 
            JOIN employers e ON o.employer_id = e.employer_id 
            WHERE o.opportunity_id=?
        ");
        $stmt->execute([$opportunity_id]);
        $opportunity = $stmt->fetch();
        
        $matched = array_intersect($student_skills, $required_skills);
        $missing = array_diff($required_skills, $student_skills);
        $match_pct = count($required_skills) > 0 ? (count($matched) / count($required_skills)) * 100 : 50;
        
        $feedback = [
            'has_feedback' => true,
            'match_percentage' => round($match_pct, 1),
            'strengths' => [],
            'weaknesses' => [],
            'recommendations' => [],
            'skill_analysis' => [
                'matched' => array_values($matched),
                'missing' => array_values(array_slice($missing, 0, 10)),
                'total_required' => count($required_skills),
                'total_matched' => count($matched),
                'total_missing' => count($missing)
            ],
            'student' => [
                'course' => $student['course'] ?? 'Unknown',
                'skills_count' => count($student_skills)
            ],
            'opportunity' => [
                'title' => $opportunity['title'] ?? 'Unknown',
                'company' => $opportunity['company_name'] ?? 'Unknown'
            ]
        ];
        
        // Generate strengths
        if (count($matched) > 0) {
            $feedback['strengths'][] = "You have " . count($matched) . " matching skill(s): " . implode(', ', array_slice($matched, 0, 3));
        }
        
        // Generate weaknesses
        if (count($missing) > 0) {
            $feedback['weaknesses'][] = "Missing important skills: " . implode(', ', array_slice($missing, 0, 5));
        }
        
        // Generate recommendations
        if ($match_pct < 30) {
            $feedback['recommendations'][] = [
                'type' => 'skill_gap',
                'message' => "Consider developing these skills: " . implode(', ', array_slice($missing, 0, 5)),
                'action' => 'Add these skills to your profile'
            ];
            $feedback['success_probability'] = 'Low';
            $feedback['success_message'] = 'Your current skills don\'t match well. Consider other opportunities.';
        } elseif ($match_pct < 60) {
            $feedback['recommendations'][] = [
                'type' => 'skill_improvement',
                'message' => "Improve your match by learning: " . implode(', ', array_slice($missing, 0, 3)),
                'action' => 'Take online courses in these areas'
            ];
            $feedback['success_probability'] = 'Medium';
            $feedback['success_message'] = 'You have a moderate chance. Consider improving your skills.';
        } else {
            $feedback['recommendations'][] = [
                'type' => 'apply',
                'message' => "You are well-qualified for this position!",
                'action' => 'Apply now with confidence'
            ];
            $feedback['success_probability'] = 'High';
            $feedback['success_message'] = 'You have a strong chance of being shortlisted!';
        }
        
        return $feedback;
    }
    
    private function fallbackRecommendations($student_id) {
        global $pdo;
        
        $stmt = $pdo->prepare("
            SELECT sk.skill_name, COUNT(os.opportunity_id) as demand
            FROM opportunity_skills os
            JOIN skills sk ON os.skill_id = sk.skill_id
            GROUP BY sk.skill_id
            ORDER BY demand DESC
            LIMIT 10
        ");
        $top_skills = $stmt->fetchAll();
        
        // Get student's current skills
        $stmt = $pdo->prepare("
            SELECT sk.skill_name 
            FROM student_skills ss 
            JOIN skills sk ON ss.skill_id = sk.skill_id 
            WHERE ss.student_id = ?
        ");
        $stmt->execute([$student_id]);
        $current = array_column($stmt->fetchAll(), 'skill_name');
        
        $recommendations = [];
        foreach ($top_skills as $skill) {
            if (!in_array($skill['skill_name'], $current)) {
                $recommendations[] = [
                    'skill' => $skill['skill_name'],
                    'importance' => 0.7,
                    'category' => 'In-Demand',
                    'reason' => "{$skill['demand']} jobs require this skill",
                    'demand_count' => $skill['demand']
                ];
                if (count($recommendations) >= 5) break;
            }
        }
        
        return $recommendations;
    }
}
?>