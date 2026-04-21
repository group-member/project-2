#!/usr/bin/env python3
"""
SmartMatch ML Model - Trained on placement data
"""

import sys
import json
import mysql.connector
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.preprocessing import LabelEncoder
from sklearn.feature_extraction.text import TfidfVectorizer
import joblib
import os

# Model paths
MODEL_DIR = os.path.join(os.path.dirname(__file__), 'models')
MATCHING_MODEL = os.path.join(MODEL_DIR, 'matching_model.pkl')
SKILL_PREDICTOR = os.path.join(MODEL_DIR, 'skill_predictor.pkl')
TFIDF = os.path.join(MODEL_DIR, 'tfidf.pkl')
COURSE_ENCODER = os.path.join(MODEL_DIR, 'course_encoder.pkl')

# Create model directory if not exists
os.makedirs(MODEL_DIR, exist_ok=True)

def get_db_connection():
    return mysql.connector.connect(
        host='localhost',
        user='root',
        password='',
        database='smartmatch_system'
    )

def train_matching_model():
    """Train Random Forest model on historical applications"""
    conn = get_db_connection()
    
    # Get training data from successful and unsuccessful applications
    query = """
    SELECT 
        s.course,
        s.year_of_study,
        GROUP_CONCAT(DISTINCT sk.skill_name) as student_skills,
        GROUP_CONCAT(DISTINCT osk.skill_name) as required_skills,
        a.ml_match_score as actual_score,
        CASE WHEN a.status = 'accepted' THEN 1 ELSE 0 END as success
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
    
    if df.empty:
        # Generate synthetic training data
        df = generate_synthetic_data(1000)
    
    # Create features
    df['skill_overlap'] = df.apply(lambda x: calculate_overlap(x['student_skills'], x['required_skills']), axis=1)
    
    # Encode course
    le = LabelEncoder()
    df['course_encoded'] = le.fit_transform(df['course'].fillna('Unknown'))
    
    # TF-IDF for skills
    tfidf = TfidfVectorizer(max_features=50, token_pattern=r'[^,]+')
    skill_text = df['student_skills'].fillna('') + ' ' + df['required_skills'].fillna('')
    skill_features = tfidf.fit_transform(skill_text).toarray()
    
    # Prepare features
    X = np.hstack([df[['year_of_study', 'skill_overlap']].values, 
                   df[['course_encoded']].values, 
                   skill_features])
    y = df['actual_score'].fillna(df['skill_overlap']).values
    
    # Train model
    model = RandomForestRegressor(n_estimators=100, max_depth=15, random_state=42, n_jobs=-1)
    model.fit(X, y)
    
    # Save model and transformers
    joblib.dump(model, MATCHING_MODEL)
    joblib.dump(tfidf, TFIDF)
    joblib.dump(le, COURSE_ENCODER)
    
    print(json.dumps({'status': 'success', 'message': 'Model trained'}))
    return model

def generate_synthetic_data(n=1000):
    """Generate synthetic training data"""
    np.random.seed(42)
    courses = ['Computer Science', 'Information Technology', 'Software Engineering', 'Data Science', 'Cybersecurity']
    skills = ['Python', 'Java', 'SQL', 'JavaScript', 'React', 'Machine Learning', 'Data Analysis', 
              'Cloud Computing', 'Communication', 'Teamwork', 'Problem Solving']
    
    data = []
    for _ in range(n):
        course = np.random.choice(courses)
        year = np.random.randint(2, 5)
        num_student = np.random.randint(2, 6)
        student_skills = ','.join(np.random.choice(skills, num_student, replace=False))
        
        num_required = np.random.randint(2, 5)
        required_skills = ','.join(np.random.choice(skills, num_required, replace=False))
        
        overlap = calculate_overlap(student_skills, required_skills)
        score = overlap + np.random.normal(0, 5)
        score = max(0, min(100, score))
        
        data.append({
            'course': course,
            'year_of_study': year,
            'student_skills': student_skills,
            'required_skills': required_skills,
            'actual_score': score,
            'success': 1 if score > 60 else 0
        })
    
    return pd.DataFrame(data)

def calculate_overlap(student_skills, required_skills):
    """Calculate skill overlap percentage"""
    if pd.isna(student_skills) or pd.isna(required_skills):
        return 0
    s_set = set(str(student_skills).split(','))
    r_set = set(str(required_skills).split(','))
    if len(r_set) == 0:
        return 50
    return len(s_set & r_set) / len(r_set) * 100

def predict_match(student_id, opportunity_id):
    """Predict match score for a student-opportunity pair"""
    conn = get_db_connection()
    cursor = conn.cursor(dictionary=True)
    
    # Get student data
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
    
    # Get opportunity data
    cursor.execute("""
        SELECT o.title, GROUP_CONCAT(DISTINCT sk.skill_name) as required_skills
        FROM opportunities o
        LEFT JOIN opportunity_skills os ON o.opportunity_id = os.opportunity_id
        LEFT JOIN skills sk ON os.skill_id = sk.skill_id
        WHERE o.opportunity_id = %s
        GROUP BY o.opportunity_id
    """, (opportunity_id,))
    opportunity = cursor.fetchone()
    conn.close()
    
    if not student or not opportunity:
        return 50
    
    # Load model
    if not os.path.exists(MATCHING_MODEL):
        train_matching_model()
    
    model = joblib.load(MATCHING_MODEL)
    tfidf = joblib.load(TFIDF)
    le = joblib.load(COURSE_ENCODER)
    
    # Prepare features
    overlap = calculate_overlap(student['skills'], opportunity['required_skills'])
    course_encoded = le.transform([student['course']])[0] if student['course'] in le.classes_ else 0
    
    skill_text = (student['skills'] or '') + ' ' + (opportunity['required_skills'] or '')
    skill_features = tfidf.transform([skill_text]).toarray()
    
    X = np.hstack([[student['year_of_study'], overlap], [course_encoded], skill_features]).reshape(1, -1)
    
    # Predict
    score = float(model.predict(X)[0])
    score = max(0, min(100, score))
    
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

def get_skill_recommendations(student_id):
    """Get skill recommendations based on market demand"""
    conn = get_db_connection()
    cursor = conn.cursor(dictionary=True)
    
    # Get student's current skills
    cursor.execute("""
        SELECT sk.skill_name FROM student_skills ss
        JOIN skills sk ON ss.skill_id = sk.skill_id
        WHERE ss.student_id = %s
    """, (student_id,))
    current = set([row['skill_name'] for row in cursor.fetchall()])
    
    # Get in-demand skills from successful placements
    cursor.execute("""
        SELECT sk.skill_name, COUNT(*) as demand
        FROM applications a
        JOIN opportunity_skills os ON a.opportunity_id = os.opportunity_id
        JOIN skills sk ON os.skill_id = sk.skill_id
        WHERE a.status = 'accepted'
        GROUP BY sk.skill_id
        ORDER BY demand DESC
        LIMIT 10
    """)
    recommendations = []
    total = sum([row['demand'] for row in cursor.fetchall()]) or 1
    
    cursor.execute("""
        SELECT sk.skill_name, COUNT(*) as demand
        FROM applications a
        JOIN opportunity_skills os ON a.opportunity_id = os.opportunity_id
        JOIN skills sk ON os.skill_id = sk.skill_id
        WHERE a.status = 'accepted'
        GROUP BY sk.skill_id
        ORDER BY demand DESC
        LIMIT 10
    """)
    
    for row in cursor.fetchall():
        if row['skill_name'] not in current:
            recommendations.append({
                'skill': row['skill_name'],
                'importance': row['demand'] / total
            })
    
    conn.close()
    return recommendations[:5]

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
    
    elif command == 'recommend' and len(sys.argv) == 3:
        student_id = int(sys.argv[2])
        recs = get_skill_recommendations(student_id)
        print(json.dumps({'recommendations': recs}))
    
    else:
        print(json.dumps({'error': 'Invalid command'}))