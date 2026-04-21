#!/usr/bin/env python3
"""
SmartMatch ML Model - Advanced AI Feedback System
"""

import sys
import json
import mysql.connector
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor, RandomForestClassifier
from sklearn.preprocessing import LabelEncoder, StandardScaler
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import joblib
import os
import warnings
import re
warnings.filterwarnings('ignore')

# Model paths
MODEL_DIR = os.path.join(os.path.dirname(__file__), 'models')
MATCHING_MODEL = os.path.join(MODEL_DIR, 'matching_model.pkl')
FEEDBACK_MODEL = os.path.join(MODEL_DIR, 'feedback_model.pkl')
TFIDF = os.path.join(MODEL_DIR, 'tfidf.pkl')
COURSE_ENCODER = os.path.join(MODEL_DIR, 'course_encoder.pkl')
SCALER = os.path.join(MODEL_DIR, 'scaler.pkl')
SKILL_VECTORIZER = os.path.join(MODEL_DIR, 'skill_vectorizer.pkl')

os.makedirs(MODEL_DIR, exist_ok=True)

def get_db_connection():
    return mysql.connector.connect(
        host='localhost',
        user='root',
        password='',
        database='smartmatch_system'
    )

def calculate_overlap(student_skills, required_skills):
    """Calculate skill overlap percentage"""
    if not student_skills or not required_skills:
        return 0
    if pd.isna(student_skills) or pd.isna(required_skills):
        return 0
    s_set = set(str(student_skills).split(','))
    r_set = set(str(required_skills).split(','))
    if len(r_set) == 0:
        return 50
    return len(s_set & r_set) / len(r_set) * 100

def calculate_weighted_score(student_skills, required_skills, student_course, required_course_keywords):
    """Calculate weighted match score considering course relevance"""
    # Skill match (60% weight)
    skill_match = calculate_overlap(student_skills, required_skills)
    
    # Course relevance (40% weight)
    course_relevance = 0
    if student_course and required_course_keywords:
        student_keywords = set(student_course.lower().split())
        required_keywords = set(required_course_keywords.lower().split())
        common = student_keywords & required_keywords
        if len(required_keywords) > 0:
            course_relevance = (len(common) / len(required_keywords)) * 100
    
    # Weighted final score
    final_score = (skill_match * 0.6) + (course_relevance * 0.4)
    return min(100, max(0, final_score))

def generate_intelligent_feedback(student_skills, required_skills, student_course, opportunity_title, opportunity_description):
    """Generate AI-powered feedback explaining match score"""
    
    student_skill_set = set(str(student_skills).split(',')) if student_skills else set()
    required_skill_set = set(str(required_skills).split(',')) if required_skills else set()
    
    matched_skills = list(student_skill_set & required_skill_set)
    missing_skills = list(required_skill_set - student_skill_set)
    
    # Calculate match percentage
    if len(required_skill_set) > 0:
        skill_match_pct = (len(matched_skills) / len(required_skill_set)) * 100
    else:
        skill_match_pct = 50
    
    # Generate feedback based on match level
    feedback = {
        'match_percentage': round(skill_match_pct, 1),
        'strengths': [],
        'weaknesses': [],
        'recommendations': [],
        'skill_analysis': {
            'matched': matched_skills[:10],
            'missing': missing_skills[:10],
            'total_required': len(required_skill_set),
            'total_matched': len(matched_skills),
            'total_missing': len(missing_skills)
        }
    }
    
    # Analyze strengths
    if matched_skills:
        if len(matched_skills) >= 3:
            feedback['strengths'].append(f"You have {len(matched_skills)} relevant skills that match this position")
        elif len(matched_skills) >= 1:
            feedback['strengths'].append(f"You have {len(matched_skills)} matching skill(s): {', '.join(matched_skills[:3])}")
    
    # Analyze weaknesses
    if missing_skills:
        if len(missing_skills) >= 5:
            feedback['weaknesses'].append(f"You are missing {len(missing_skills)} key skills required for this position")
        elif len(missing_skills) >= 1:
            feedback['weaknesses'].append(f"Missing important skills: {', '.join(missing_skills[:5])}")
    
    # Course relevance analysis
    if student_course:
        # Extract keywords from opportunity title and description
        text = (opportunity_title + ' ' + opportunity_description).lower()
        course_keywords = ['computer', 'it', 'information', 'technology', 'software', 'programming', 
                          'data', 'network', 'security', 'web', 'database', 'system', 'engineering']
        
        relevant_keywords = [kw for kw in course_keywords if kw in text]
        
        if relevant_keywords and 'computer' not in student_course.lower() and 'it' not in student_course.lower():
            feedback['weaknesses'].append(f"This opportunity is in {', '.join(relevant_keywords[:2])} field, while your background is in {student_course}")
        elif 'computer' in student_course.lower() or 'it' in student_course.lower():
            if relevant_keywords:
                feedback['strengths'].append(f"Your {student_course} background aligns with this IT position")
    
    # Generate recommendations
    if skill_match_pct < 30:
        feedback['recommendations'].append({
            'type': 'skill_gap',
            'message': f"Consider developing these skills: {', '.join(missing_skills[:5])}",
            'action': 'Add these skills to your profile'
        })
        feedback['recommendations'].append({
            'type': 'alternative',
            'message': "Look for opportunities that match your current skills better",
            'action': 'Browse IT-related opportunities'
        })
    elif skill_match_pct < 60:
        feedback['recommendations'].append({
            'type': 'skill_improvement',
            'message': f"Improve your match by learning: {', '.join(missing_skills[:3])}",
            'action': 'Take online courses in these areas'
        })
        feedback['recommendations'].append({
            'type': 'profile',
            'message': "Add more details to your profile to increase visibility",
            'action': 'Complete your profile'
        })
    else:
        feedback['recommendations'].append({
            'type': 'apply',
            'message': "You are well-qualified for this position!",
            'action': 'Apply now with confidence'
        })
    
    # Add success probability
    if skill_match_pct >= 70:
        feedback['success_probability'] = 'High'
        feedback['success_message'] = 'You have a strong chance of being shortlisted!'
    elif skill_match_pct >= 40:
        feedback['success_probability'] = 'Medium'
        feedback['success_message'] = 'You have a moderate chance. Consider improving your skills.'
    else:
        feedback['success_probability'] = 'Low'
        feedback['success_message'] = 'Your current skills don\'t match well. Consider other opportunities.'
    
    return feedback

def train_matching_model():
    """Train the ML model"""
    print("Training ML models...", flush=True)
    conn = get_db_connection()
    
    # Get all applications with their outcomes
    query = """
    SELECT 
        a.application_id,
        s.course,
        s.year_of_study,
        GROUP_CONCAT(DISTINCT sk.skill_name) as student_skills,
        o.title as opportunity_title,
        o.description as opportunity_description,
        GROUP_CONCAT(DISTINCT osk.skill_name) as required_skills,
        a.status,
        a.ml_match_score
    FROM applications a
    JOIN students s ON a.student_id = s.student_id
    JOIN opportunities o ON a.opportunity_id = o.opportunity_id
    LEFT JOIN student_skills ss ON s.student_id = ss.student_id
    LEFT JOIN skills sk ON ss.skill_id = sk.skill_id
    LEFT JOIN opportunity_skills os ON o.opportunity_id = os.opportunity_id
    LEFT JOIN skills osk ON os.skill_id = osk.skill_id
    GROUP BY a.application_id
    """
    
    df = pd.read_sql(query, conn)
    conn.close()
    
    if df.empty or len(df) < 20:
        print("Generating synthetic training data...", flush=True)
        df = generate_synthetic_data(1000)
    
    # Create features
    df['skill_overlap'] = df.apply(lambda x: calculate_overlap(x['student_skills'], x['required_skills']), axis=1)
    
    # Encode course
    le = LabelEncoder()
    df['course_encoded'] = le.fit_transform(df['course'].fillna('Unknown'))
    
    # TF-IDF for skills
    tfidf = TfidfVectorizer(max_features=100, token_pattern=r'[^,]+')
    skill_text = df['student_skills'].fillna('') + ' ' + df['required_skills'].fillna('')
    skill_features = tfidf.fit_transform(skill_text).toarray()
    
    # Scale numeric features
    scaler = StandardScaler()
    numeric_features = scaler.fit_transform(df[['year_of_study', 'skill_overlap']].values)
    
    # Prepare features
    X = np.hstack([numeric_features, df[['course_encoded']].values, skill_features])
    
    # Target: match score (0-100)
    y = df['ml_match_score'].fillna(df['skill_overlap']).values
    
    # Train model
    model = RandomForestRegressor(n_estimators=100, max_depth=15, random_state=42, n_jobs=-1)
    model.fit(X, y)
    
    # Save model and transformers
    joblib.dump(model, MATCHING_MODEL)
    joblib.dump(tfidf, TFIDF)
    joblib.dump(le, COURSE_ENCODER)
    joblib.dump(scaler, SCALER)
    
    print(json.dumps({'status': 'success', 'message': 'Models trained successfully'}), flush=True)
    return model

def generate_synthetic_data(n=1000):
    """Generate synthetic training data covering various fields"""
    np.random.seed(42)
    
    courses = [
        'Computer Science', 'Information Technology', 'Software Engineering', 
        'Data Science', 'Cybersecurity', 'Business IT', 'Network Engineering',
        'Education', 'Business Administration', 'Accounting', 'Marketing',
        'Civil Engineering', 'Mechanical Engineering', 'Electrical Engineering',
        'Nursing', 'Medicine', 'Law', 'Journalism', 'Psychology'
    ]
    
    all_skills = {
        'Computer Science': ['Python', 'Java', 'Algorithms', 'Data Structures', 'SQL', 'C++'],
        'Information Technology': ['Networking', 'Security', 'Database', 'Linux', 'Cloud', 'ITIL'],
        'Software Engineering': ['Git', 'Agile', 'Testing', 'APIs', 'Design Patterns', 'JavaScript'],
        'Data Science': ['Python', 'Statistics', 'Machine Learning', 'SQL', 'Data Visualization', 'Pandas'],
        'Cybersecurity': ['Network Security', 'Cryptography', 'Risk Assessment', 'Linux', 'Penetration Testing'],
        'Business IT': ['ERP', 'Business Analysis', 'Project Management', 'CRM', 'Data Analytics'],
        'Education': ['Teaching Methods', 'Curriculum Design', 'Assessment', 'Classroom Management', 'Lesson Planning'],
        'Business Administration': ['Leadership', 'Strategic Planning', 'Finance', 'Marketing', 'Operations'],
        'Accounting': ['Financial Reporting', 'Taxation', 'Auditing', 'QuickBooks', 'Excel'],
        'Marketing': ['Social Media', 'SEO', 'Content Creation', 'Analytics', 'Brand Management'],
        'Civil Engineering': ['AutoCAD', 'Structural Analysis', 'Construction Management', 'Surveying'],
        'Mechanical Engineering': ['SolidWorks', 'Thermodynamics', 'CAD', 'Manufacturing', 'MATLAB'],
        'Electrical Engineering': ['Circuit Design', 'PLC', 'Embedded Systems', 'Power Systems', 'MATLAB'],
        'Nursing': ['Patient Care', 'Medical Terminology', 'CPR', 'EMR', 'Clinical Skills'],
        'Medicine': ['Diagnosis', 'Patient History', 'Medical Ethics', 'Pharmacology', 'Anatomy'],
        'Law': ['Legal Research', 'Contract Law', 'Criminal Law', 'Corporate Law', 'Legal Writing'],
        'Journalism': ['Writing', 'Editing', 'Research', 'Interviewing', 'Social Media'],
        'Psychology': ['Counseling', 'Research Methods', 'Behavioral Analysis', 'Psychotherapy', 'Assessment']
    }
    
    data = []
    for _ in range(n):
        course = np.random.choice(courses)
        year = np.random.randint(1, 5)
        
        # Get skills for this course
        course_skills = all_skills.get(course, ['Communication', 'Teamwork', 'Problem Solving'])
        num_student = np.random.randint(3, min(8, len(course_skills) + 2))
        student_skills = ','.join(np.random.choice(course_skills, num_student, replace=False))
        
        # Random opportunity title (mix of fields)
        fields = ['IT', 'Education', 'Business', 'Engineering', 'Medical', 'Legal']
        field = np.random.choice(fields)
        
        if field == 'IT':
            opp_skills = ['Python', 'Java', 'SQL', 'JavaScript', 'React', 'Cloud', 'DevOps']
            opp_title = np.random.choice(['Software Developer', 'IT Support', 'Data Analyst', 'Network Engineer', 'Web Developer'])
        elif field == 'Education':
            opp_skills = ['Teaching', 'Curriculum Design', 'Assessment', 'Classroom Management', 'Lesson Planning']
            opp_title = np.random.choice(['Teacher', 'Curriculum Developer', 'Education Coordinator', 'Tutor', 'Instructor'])
        elif field == 'Business':
            opp_skills = ['Marketing', 'Sales', 'Finance', 'Project Management', 'Communication', 'Leadership']
            opp_title = np.random.choice(['Business Analyst', 'Marketing Assistant', 'Sales Representative', 'Project Coordinator'])
        elif field == 'Engineering':
            opp_skills = ['AutoCAD', 'MATLAB', 'Design', 'Analysis', 'Project Management', 'Technical Writing']
            opp_title = np.random.choice(['Civil Engineer', 'Mechanical Engineer', 'Electrical Engineer', 'Design Engineer'])
        else:
            opp_skills = ['Communication', 'Research', 'Writing', 'Analysis', 'Organization', 'Teamwork']
            opp_title = np.random.choice(['Research Assistant', 'Administrative Assistant', 'Coordinator'])
        
        num_required = np.random.randint(3, 7)
        required_skills = ','.join(np.random.choice(opp_skills, num_required, replace=False))
        
        # Calculate match based on overlap
        overlap = calculate_overlap(student_skills, required_skills)
        
        # Determine outcome based on match
        if overlap >= 70:
            status = np.random.choice(['accepted', 'shortlisted'], p=[0.7, 0.3])
        elif overlap >= 40:
            status = np.random.choice(['shortlisted', 'viewed', 'pending'], p=[0.2, 0.4, 0.4])
        else:
            status = np.random.choice(['rejected', 'pending'], p=[0.7, 0.3])
        
        match_score = overlap + np.random.normal(0, 8)
        match_score = max(0, min(100, match_score))
        
        data.append({
            'course': course,
            'year_of_study': year,
            'student_skills': student_skills,
            'opportunity_title': opp_title,
            'opportunity_description': f"We are looking for a {opp_title} to join our team...",
            'required_skills': required_skills,
            'status': status,
            'ml_match_score': round(match_score, 2)
        })
    
    return pd.DataFrame(data)

def predict_match(student_id, opportunity_id):
    """Predict match score using ML model"""
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        
        cursor.execute("""
            SELECT s.course, s.year_of_study,
                   GROUP_CONCAT(DISTINCT sk.skill_name) as skills
            FROM students s
            LEFT JOIN student_skills ss ON s.student_id = ss.student_id
            LEFT JOIN skills sk ON ss.skill_id = sk.skill_id
            WHERE s.student_id = %s
            GROUP BY s.student_id
        """, (student_id,))
        student = cursor.fetchone()
        
        cursor.execute("""
            SELECT o.title, o.description,
                   GROUP_CONCAT(DISTINCT sk.skill_name) as required_skills
            FROM opportunities o
            LEFT JOIN opportunity_skills os ON o.opportunity_id = os.opportunity_id
            LEFT JOIN skills sk ON os.skill_id = sk.skill_id
            WHERE o.opportunity_id = %s
            GROUP BY o.opportunity_id
        """, (opportunity_id,))
        opportunity = cursor.fetchone()
        conn.close()
        
        if not student or not opportunity:
            return calculate_weighted_score(None, None, student['course'] if student else None, None)
        
        # Calculate weighted score
        score = calculate_weighted_score(
            student['skills'], 
            opportunity['required_skills'],
            student['course'],
            opportunity['title'] + ' ' + (opportunity['description'] or '')
        )
        
        # Update database
        conn = get_db_connection()
        cursor = conn.cursor()
        cursor.execute("""
            UPDATE applications SET ml_match_score = %s 
            WHERE student_id = %s AND opportunity_id = %s
        """, (score, student_id, opportunity_id))
        conn.commit()
        conn.close()
        
        return round(score, 2)
        
    except Exception as e:
        print(f"Error in predict_match: {str(e)}", flush=True)
        return 50

def get_match_feedback(student_id, opportunity_id):
    """Generate detailed AI feedback for a student-opportunity pair"""
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        
        # Get student data
        cursor.execute("""
            SELECT s.course, s.year_of_study, s.full_name,
                   GROUP_CONCAT(DISTINCT sk.skill_name) as skills
            FROM students s
            LEFT JOIN student_skills ss ON s.student_id = ss.student_id
            LEFT JOIN skills sk ON ss.skill_id = sk.skill_id
            WHERE s.student_id = %s
            GROUP BY s.student_id
        """, (student_id,))
        student = cursor.fetchone()
        
        # Get opportunity data
        cursor.execute("""
            SELECT o.title, o.description, o.type, e.company_name,
                   GROUP_CONCAT(DISTINCT sk.skill_name) as required_skills
            FROM opportunities o
            JOIN employers e ON o.employer_id = e.employer_id
            LEFT JOIN opportunity_skills os ON o.opportunity_id = os.opportunity_id
            LEFT JOIN skills sk ON os.skill_id = sk.skill_id
            WHERE o.opportunity_id = %s
            GROUP BY o.opportunity_id
        """, (opportunity_id,))
        opportunity = cursor.fetchone()
        conn.close()
        
        if not student or not opportunity:
            return {'has_feedback': False}
        
        # Generate intelligent feedback
        feedback = generate_intelligent_feedback(
            student['skills'],
            opportunity['required_skills'],
            student['course'],
            opportunity['title'],
            opportunity['description'] or ''
        )
        
        # Add student and opportunity info
        feedback['student'] = {
            'name': student['full_name'],
            'course': student['course'],
            'year': student['year_of_study'],
            'skills_count': len(student['skills'].split(',')) if student['skills'] else 0
        }
        
        feedback['opportunity'] = {
            'title': opportunity['title'],
            'company': opportunity['company_name'],
            'type': opportunity['type']
        }
        
        return feedback
        
    except Exception as e:
        print(f"Error in get_match_feedback: {str(e)}", flush=True)
        return {'has_feedback': False, 'error': str(e)}

def get_skill_recommendations(student_id):
    """Get personalized AI skill recommendations"""
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        
        # Get student's current skills and course
        cursor.execute("""
            SELECT s.course, s.year_of_study,
                   GROUP_CONCAT(DISTINCT sk.skill_name) as current_skills
            FROM students s
            LEFT JOIN student_skills ss ON s.student_id = ss.student_id
            LEFT JOIN skills sk ON ss.skill_id = sk.skill_id
            WHERE s.student_id = %s
            GROUP BY s.student_id
        """, (student_id,))
        student = cursor.fetchone()
        
        current_skills = set(student['current_skills'].split(',')) if student['current_skills'] else set()
        
        # Get in-demand skills from the market
        cursor.execute("""
            SELECT sk.skill_name, sk.category, COUNT(os.opportunity_id) as demand,
                   AVG(CASE WHEN a.status IN ('accepted', 'shortlisted') THEN 1 ELSE 0 END) as success_rate
            FROM skills sk
            LEFT JOIN opportunity_skills os ON sk.skill_id = os.skill_id
            LEFT JOIN opportunities o ON os.opportunity_id = o.opportunity_id
            LEFT JOIN applications a ON o.opportunity_id = a.opportunity_id
            WHERE o.status = 'open' OR o.status IS NULL
            GROUP BY sk.skill_id
            ORDER BY demand DESC, success_rate DESC
            LIMIT 20
        """)
        market_skills = cursor.fetchall()
        conn.close()
        
        recommendations = []
        
        for skill in market_skills:
            if skill['skill_name'] not in current_skills:
                # Calculate importance score based on demand and success rate
                importance = (skill['demand'] / max(1, market_skills[0]['demand'])) * 0.6
                if skill['success_rate']:
                    importance += skill['success_rate'] * 0.4
                importance = min(1.0, importance)
                
                # Generate reason
                if skill['demand'] > 10:
                    reason = f"High demand: {skill['demand']} jobs require this skill"
                elif skill['success_rate'] and skill['success_rate'] > 0.5:
                    reason = "Leads to successful placements"
                else:
                    reason = f"Valuable in {skill['category'] or 'your'} field"
                
                recommendations.append({
                    'skill': skill['skill_name'],
                    'importance': round(importance, 2),
                    'category': skill['category'] or 'General',
                    'reason': reason,
                    'demand_count': skill['demand']
                })
                
                if len(recommendations) >= 5:
                    break
        
        return recommendations
        
    except Exception as e:
        print(f"Error in get_skill_recommendations: {str(e)}", flush=True)
        return []

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'No command specified'}))
        sys.exit(1)
    
    command = sys.argv[1]
    
    if command == 'train':
        train_matching_model()
    
    elif command == 'predict' and len(sys.argv) == 4:
        student_id = int(sys.argv[2])
        opp_id = int(sys.argv[3])
        score = predict_match(student_id, opp_id)
        print(json.dumps({'match_score': score}))
    
    elif command == 'feedback' and len(sys.argv) == 4:
        student_id = int(sys.argv[2])
        opp_id = int(sys.argv[3])
        feedback = get_match_feedback(student_id, opp_id)
        print(json.dumps(feedback))
    
    elif command == 'recommend' and len(sys.argv) == 3:
        student_id = int(sys.argv[2])
        recs = get_skill_recommendations(student_id)
        print(json.dumps({'recommendations': recs}))
    
    else:
        print(json.dumps({'error': 'Invalid command'}))