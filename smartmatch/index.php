<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if logged in
if (isLoggedIn()) {
    $role = getUserRole();
    header("Location: $role/dashboard.php");
    exit();
}

$page_title = 'Home';
include 'includes/header.php';
?>

<!-- Hero Section -->
<div class="hero-section bg-primary text-white py-5 mb-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="display-4 fw-bold">SmartMatch System</h1>
                <p class="lead">Intelligent Internship & Attachment Placement Platform</p>
                <p>Connect students with the right opportunities using our AI-powered matching algorithm.</p>
                <div class="mt-4">
              <a href="auth/register.php" class="btn btn-light btn-lg me-2">
    <i class="bi bi-person-plus"></i> Student Register
</a>

<a href="auth/register-employer.php" class="btn btn-outline-light btn-lg">
    <i class="bi bi-building"></i> Employer Register
</a>

<a href="auth/login.php" class="btn btn-outline-light btn-lg">
    <i class="bi bi-box-arrow-in-right"></i> Login
</a>
                </div>
            </div>
            <div class="col-md-6 text-center">
                <i class="bi bi-briefcase-fill" style="font-size: 200px;"></i>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="container mb-5">
    <div class="row text-center mb-4">
        <div class="col-md-12">
            <h2>Why Choose SmartMatch?</h2>
            <p class="lead">Revolutionizing the internship placement process</p>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-robot fs-1 text-primary"></i>
                    <h5 class="card-title mt-3">AI-Powered Matching</h5>
                    <p class="card-text">Intelligent algorithm matches students with opportunities based on skills and requirements.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-graph-up fs-1 text-success"></i>
                    <h5 class="card-title mt-3">Skill Gap Analysis</h5>
                    <p class="card-text">Identify missing skills and get personalized recommendations for improvement.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-bell fs-1 text-warning"></i>
                    <h5 class="card-title mt-3">Real-time Notifications</h5>
                    <p class="card-text">Stay updated with instant alerts on applications, matches, and opportunities.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-3">
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-file-earmark-text fs-1 text-info"></i>
                    <h5 class="card-title mt-3">Document Management</h5>
                    <p class="card-text">Upload CV, cover letters, and insurance documents securely.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-bar-chart fs-1 text-danger"></i>
                    <h5 class="card-title mt-3">Analytics & Reports</h5>
                    <p class="card-text">Track placement rates, popular skills, and application trends.</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="bi bi-shield-check fs-1 text-secondary"></i>
                    <h5 class="card-title mt-3">Secure Platform</h5>
                    <p class="card-text">Your data is protected with industry-standard security measures.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- How It Works -->
<div class="bg-light py-5">
    <div class="container">
        <div class="row text-center mb-4">
            <div class="col-md-12">
                <h2>How It Works</h2>
                <p class="lead">Simple process for students and employers</p>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-3 text-center">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <h3 class="mb-0">1</h3>
                </div>
                <h5>Register</h5>
                <p>Create your account as a student or employer</p>
            </div>
            <div class="col-md-3 text-center">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <h3 class="mb-0">2</h3>
                </div>
                <h5>Complete Profile</h5>
                <p>Add your skills, documents, and requirements</p>
            </div>
            <div class="col-md-3 text-center">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <h3 class="mb-0">3</h3>
                </div>
                <h5>Get Matched</h5>
                <p>Our AI finds the best matches for you</p>
            </div>
            <div class="col-md-3 text-center">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <h3 class="mb-0">4</h3>
                </div>
                <h5>Connect & Apply</h5>
                <p>Apply to opportunities or invite candidates</p>
            </div>
        </div>
    </div>
</div>

<!-- Stats Section -->
<div class="container py-5">
    <div class="row text-center">
        <div class="col-md-3">
            <h3 class="text-primary">500+</h3>
            <p>Active Students</p>
        </div>
        <div class="col-md-3">
            <h3 class="text-primary">100+</h3>
            <p>Companies</p>
        </div>
        <div class="col-md-3">
            <h3 class="text-primary">200+</h3>
            <p>Opportunities</p>
        </div>
        <div class="col-md-3">
            <h3 class="text-primary">85%</h3>
            <p>Placement Rate</p>
        </div>
    </div>
</div>

<!-- Call to Action -->
<div class="bg-primary text-white py-5">
    <div class="container text-center">
        <h3>Ready to find your perfect match?</h3>
        <p class="lead mb-4">Join SmartMatch today and transform your internship experience</p>
        <a href="auth/register.php" class="btn btn-light btn-lg">Get Started</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>