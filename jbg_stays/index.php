<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>JBG House Stays | Njiro Arusha</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body id="top">
  <!-- Loading spinner -->
  <div class="spinner-overlay" id="loadingSpinner">
    <div class="spinner-border text-primary" role="status">
      <span class="visually-hidden">Loading...</span>
    </div>
  </div>

  <!-- Toast notifications container -->
  <div class="toast-container"></div>

  <!-- Mobile Sidebar Navigation -->
  <div class="sidebar" id="sidebar">
    <div class="p-4">
      <img src="image/logo.png" alt="JBG Stays Logo" class="sidebar-logo-img mb-4">
      <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link active" href="#home-section">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#about-section">About</a></li>
        <li class="nav-item"><a class="nav-link" href="#facilities-section">Facilities</a></li>
        <li class="nav-item"><a class="nav-link" href="#rooms-section">Rooms</a></li>
        <li class="nav-item"><a class="nav-link" href="#booking-section">Book Now</a></li>
        <li class="nav-item"><a class="nav-link" href="#contact-section">Contact</a></li>
        <li class="nav-item mt-3"><a class="nav-link btn btn-outline-primary" href="admin/login.php">Admin Login</a>
        </li>
      </ul>
    </div>
  </div>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- Main Navigation -->
  <nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
      <a class="navbar-brand" href="index.php"><img src="image/logo.png" alt="JBG Stays Logo" class="logo-img"></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <i class="fas fa-bars" style="color: var(--gold-accent);"></i>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center">
          <li class="nav-item"><a class="nav-link" href="#top">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="#facilities-section">Facilities</a></li>
          <li class="nav-item"><a class="nav-link" href="#rooms-section">Rooms</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact-section">Contact</a></li>
          <li class="nav-item ms-lg-2">
            <button id="theme-toggle" class="btn btn-link nav-link px-2" aria-label="Toggle theme">
              <i class="fas fa-sun shadow-sm"></i>
            </button>
          </li>
          <li class="nav-item"><a class="nav-link" href="admin/login.php"><i class="fas fa-user-circle"></i></a></li>
        </ul>
      </div>

      <script>
        // Theme logic for Home Page
        const themeToggle = document.getElementById('theme-toggle');
        const themeIcon = themeToggle.querySelector('i');
        const storageKey = 'jbg_home_theme';

        const getCurrentTheme = () => localStorage.getItem(storageKey) || 'dark';

        const applyTheme = (theme) => {
          if (theme === 'light') {
            document.body.classList.add('light-theme');
            themeIcon.classList.replace('fa-sun', 'fa-moon'); // Show Moon when in Light Mode
          } else {
            document.body.classList.remove('light-theme');
            themeIcon.classList.replace('fa-moon', 'fa-sun'); // Show Sun when in Dark Mode
          }
        };

        // Initial Apply
        applyTheme(getCurrentTheme());

        themeToggle.addEventListener('click', () => {
          const newTheme = document.body.classList.contains('light-theme') ? 'dark' : 'light';
          localStorage.setItem(storageKey, newTheme);
          applyTheme(newTheme);
        });
      </script>
    </div>
  </nav>

  <!-- Home Section -->
  <section id="home-section">
    <!-- Hero Carousel -->
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
      <div class="carousel-inner">
        <div class="carousel-item active">
          <div class="hero"
            style="background-image: url('https://cdn.pixabay.com/photo/2015/09/18/01/02/pool-944908_1280.jpg')">
            <div class="hero-overlay">
              <div class="container text-center">
                <h1>Experience Njiro Arusha</h1>
                <p class="mx-auto">Discover the perfect blend of traditional hospitality and modern comfort in the heart
                  of Njiro.</p>
                <a href="#booking-section" class="btn btn-primary btn-lg rounded-pill px-4 me-2">Book Now</a>
                <a href="#rooms-section" class="btn btn-outline-light btn-lg rounded-pill px-4">Explore Rooms</a>
              </div>
            </div>
          </div>
        </div>
        <div class="carousel-item">
          <div class="hero"
            style="background-image: url('https://cdn.pixabay.com/photo/2016/10/13/09/06/travel-1737168_1280.jpg')">
            <div class="hero-overlay">
              <div class="container text-center">
                <h1>Your Home in Arusha</h1>
                <p class="mx-auto">Relax in comfortable, well-appointed accommodations designed with your needs in mind.
                </p>
                <a href="#booking-section" class="btn btn-primary btn-lg rounded-pill px-4 me-2">Book Now</a>
                <a href="#facilities-section" class="btn btn-outline-light btn-lg rounded-pill px-4">Our Facilities</a>
              </div>
            </div>
          </div>
        </div>
      </div>
      <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    </div>

    <!-- Quick Booking Box -->
    <div class="container">
      <div class="row">
        <div class="col-lg-12 mx-auto">
          <div class="search-box fade-in">
            <h4 class="serif-font mb-4 text-center" style="color: var(--gold-accent);">Quick Secure Booking</h4>
            <form id="quickBookingForm" action="api/process_payment.php" method="POST">
              <!-- Step 1: Stay Details -->
              <div class="quick-step active" id="quickStep1">
                <div class="row g-3">
                  <div class="col-md-3">
                    <label class="form-label">Facility</label>
                    <select class="form-select" name="facility" required>
                      <option value="jbg-house">JBG House Home Stays</option>
                      <option value="jbg-executive">JBG Executive Lodge</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Room Type</label>
                    <select class="form-select" name="room_type" required>
                      <option value="single">Single</option>
                      <option value="double">Double</option>
                      <option value="triple">Triple</option>
                      <option value="family">Family</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Check In</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                      <input type="text" class="form-control date-picker" name="check_in" placeholder="In date"
                        required>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Check Out</label>
                    <div class="input-group">
                      <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                      <input type="text" class="form-control date-picker" name="check_out" placeholder="Out date"
                        required>
                    </div>
                  </div>
                  <div class="col-12 mt-4 text-end">
                    <button type="button" class="btn btn-primary px-5 rounded-pill" id="nextToQuickStep2">Next: Guest
                      Details <i class="fas fa-arrow-right ms-2"></i></button>
                  </div>
                </div>
              </div>

              <!-- Step 2: Guest Details -->
              <div class="quick-step" id="quickStep2">
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control" name="guest_name" placeholder="Your Name" required>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" class="form-control" name="guest_phone" placeholder="Phone" required>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control" name="guest_email" placeholder="Email" required>
                  </div>
                  <div class="col-md-12 mt-3">
                    <label class="form-label">Payment Method</label>
                    <select class="form-select" name="payment_method" id="quickPaymentMethod" required>
                      <option value="mobile">Mobile Money</option>
                      <option value="bank">Bank Transfer</option>
                    </select>
                  </div>
                  <div id="quickMethodDetails" class="payment-info col-md-12 mt-2">
                    <small class="text-muted">Select a method to see instructions.</small>
                  </div>
                  <div class="col-12 mt-4 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-secondary px-4 rounded-pill" id="backToQuickStep1"><i
                        class="fas fa-arrow-left me-2"></i> Back</button>
                    <div class="text-end">
                      <button type="submit" class="btn btn-primary px-5 fw-bold rounded-pill">COMPLETE BOOKING</button>
                      <p class="mt-2 mb-0 small text-muted" id="quickPaymentInfo"><i class="fas fa-lock me-1"></i> Select a payment method above.</p>
                    </div>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Features Section -->
    <div class="container py-5 mt-5">
      <div class="row text-center">
        <div class="col-12">
          <h2 class="section-title text-center serif-font">Why Choose Us</h2>
        </div>
      </div>
      <div class="row mt-4">
        <div class="col-md-4 mb-4">
          <div class="card h-100 p-4 feature-card">
            <div class="text-center">
              <div class="feature-icon"><i class="fas fa-map-marker-alt"></i></div>
              <h4 class="mb-3 serif-font">Prime Location</h4>
              <p class="text-muted">Located in Njiro Arusha, giving you easy access to the city while enjoying a quiet
                retreat.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-4">
          <div class="card h-100 p-4 feature-card">
            <div class="text-center">
              <div class="feature-icon"><i class="fas fa-concierge-bell"></i></div>
              <h4 class="mb-3 serif-font">Exceptional Service</h4>
              <p class="text-muted">Our friendly staff are dedicated to ensuring your stay exceeds expectations.</p>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-4">
          <div class="card h-100 p-4 feature-card">
            <div class="text-center">
              <div class="feature-icon"><i class="fas fa-heart"></i></div>
              <h4 class="mb-3 serif-font">Home-like Comfort</h4>
              <p class="text-muted">Experience the perfect blend of homely comfort with luxury amenities.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- About Section -->
  <section id="about-section" class="py-5" style="background-color: var(--input-bg);">
    <div class="container py-5">
      <div class="row align-items-center">
        <div class="col-lg-6 mb-5 mb-lg-0">
          <div class="row g-4">
            <div class="col-6">
              <div class="card border-0 luxury-card h-100 overflow-hidden" style="background-color: var(--card-bg);">
                <img src="https://cdn.pixabay.com/photo/2017/04/28/22/16/room-2269594_1280.jpg" alt="JBG House Stays"
                  class="img-fluid" style="height: 350px; object-fit: cover;">
              </div>
            </div>
            <div class="col-6">
              <div class="card border-0 luxury-card h-100 overflow-hidden" style="background-color: var(--card-bg);">
                <img src="https://cdn.pixabay.com/photo/2016/11/18/17/20/living-room-1835923_1280.jpg"
                  alt="JBG House Living Area" class="img-fluid" style="height: 350px; object-fit: cover;">
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6 ps-lg-5">
          <h2 class="section-title serif-font">Our Story</h2>
          <p class="lead mb-4" style="color: var(--gold-accent);">Welcome to JBG House Stays in beautiful Njiro Arusha.
          </p>
          <p class="text-muted">Founded in 2018, JBG House Stays began with a vision to provide travelers with a
            home-like experience. We have grown to offer both our classic Home Stays and our premium Executive Lodge to
            suit every traveler.</p>
          <a href="#facilities-section" class="btn btn-primary rounded-pill px-4 mt-3">Explore Our Facilities</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Facilities Section -->
  <section id="facilities-section" class="py-5" style="background-color: var(--background);">
    <div class="container py-5">
      <h2 class="section-title text-center serif-font">Our Facilities</h2>

      <!-- JBG House -->
      <div class="card mb-5 border-0 fade-in luxury-card overflow-hidden" style="background-color: var(--card-bg);">
        <div class="row g-0">
          <div class="col-md-5">
            <div class="h-100 room-img-container">
              <img src="https://cdn.pixabay.com/photo/2016/11/18/17/20/living-room-1835923_1280.jpg"
                class="img-fluid w-100 h-100" style="object-fit:cover;" alt="JBG House">
            </div>
          </div>
          <div class="col-md-7">
            <div class="card-body p-4 p-lg-5">
              <h3 class="card-title serif-font text-white mb-3">JBG House Home Stays</h3>
              <p class="card-text text-muted">Experience the warm, home-like atmosphere of our flagship property.
                Perfect for families and long-term stays.</p>
              <h5 class="mt-4 serif-font" style="color: var(--gold-accent);">Amenities</h5>
              <div class="row mt-3">
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-wifi me-2" style="color: var(--gold-accent);"></i> Free WiFi
                  </div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-parking me-2" style="color: var(--gold-accent);"></i> Free
                    Parking</div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-coffee me-2" style="color: var(--gold-accent);"></i> Breakfast
                  </div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-shield-alt me-2" style="color: var(--gold-accent);"></i>
                    Security</div>
                </div>
              </div>
              <a href="#rooms-section" class="btn btn-primary rounded-pill px-4 mt-4">View Rooms</a>
            </div>
          </div>
        </div>
      </div>

      <!-- JBG Executive Lodge -->
      <div class="card mb-5 border-0 fade-in luxury-card overflow-hidden" style="background-color: var(--card-bg);">
        <div class="row g-0">
          <div class="col-md-7">
            <div class="card-body p-4 p-lg-5">
              <h3 class="card-title serif-font text-white mb-3">JBG Executive Lodge</h3>
              <p class="card-text text-muted">Designed with the business traveler in mind, JBG Executive Lodge offers
                streamlined comfort and essential amenities for a productive stay.</p>
              <h5 class="mt-4 serif-font" style="color: var(--gold-accent);">Amenities</h5>
              <div class="row mt-3">
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-wifi me-2" style="color: var(--gold-accent);"></i> High-Speed
                    WiFi</div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-parking me-2" style="color: var(--gold-accent);"></i> Private
                    Parking</div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-coffee me-2" style="color: var(--gold-accent);"></i> Breakfast &
                    Dining</div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                  <div class="amenity"><i class="fas fa-shield-alt me-2" style="color: var(--gold-accent);"></i> 24/7
                    Security</div>
                </div>
              </div>
              <a href="#rooms-section" class="btn btn-primary rounded-pill px-4 mt-4">View Rooms</a>
            </div>
          </div>
          <div class="col-md-5">
            <div class="h-100 room-img-container">
              <img src="https://cdn.pixabay.com/photo/2017/01/14/12/48/hotel-1979406_1280.jpg"
                class="img-fluid w-100 h-100" style="object-fit:cover;" alt="Executive Lodge">
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- Rooms Section -->
  <section id="rooms-section" class="py-5" style="background-color: var(--input-bg);">
    <div class="container py-5">
      <h2 class="section-title text-center serif-font">Our Rooms</h2>
      <p class="text-center mb-5 text-muted">All room types are available at both <strong>JBG House Home Stays</strong>
        and <strong>JBG Executive Lodge</strong>.</p>

      <div class="row g-4 justify-content-center">
        <!-- Single Room -->
        <div class="col-md-6 col-lg-4 fade-in room-item">
          <div class="card room-card h-100">
            <div class="position-relative">
              <div class="room-img-container"><img
                  src="https://cdn.pixabay.com/photo/2016/11/18/17/20/living-room-1835923_1280.jpg" alt="Single Room">
              </div>
              <span class="room-price shadow-lg">$55</span>
            </div>
            <div class="card-body d-flex flex-column">
              <h4 class="card-title text-white serif-font mb-3">Single Room</h4>
              <p class="card-text text-muted mb-4">Cozy and comfortable single room with essential amenities, perfect
                for solo travelers.</p>
              <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-user me-2"
                      style="color: var(--gold-accent);"></i> 1 Guest</span>
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-bed me-2"
                      style="color: var(--gold-accent);"></i> Single Bed</span>
                </div>
                <button class="btn btn-primary w-100 py-2 rounded-pill" onclick="startBooking('single', 55)">Book
                  Now</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Double Room -->
        <div class="col-md-6 col-lg-4 fade-in room-item">
          <div class="card room-card h-100">
            <div class="position-relative">
              <div class="room-img-container"><img
                  src="https://cdn.pixabay.com/photo/2016/07/08/23/36/beach-house-1505461_1280.jpg" alt="Double Room">
              </div>
              <span class="room-price shadow-lg">$75</span>
            </div>
            <div class="card-body d-flex flex-column">
              <h4 class="card-title text-white serif-font mb-3">Double Room</h4>
              <p class="card-text text-muted mb-4">Spacious double room with more space for couples, featuring modern
                furnishings.</p>
              <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-user me-2"
                      style="color: var(--gold-accent);"></i> 2 Guests</span>
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-bed me-2"
                      style="color: var(--gold-accent);"></i> Double Bed</span>
                </div>
                <button class="btn btn-primary w-100 py-2 rounded-pill" onclick="startBooking('double', 75)">Book
                  Now</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Triple Room -->
        <div class="col-md-6 col-lg-4 fade-in room-item">
          <div class="card room-card h-100">
            <div class="position-relative">
              <div class="room-img-container"><img
                  src="https://cdn.pixabay.com/photo/2020/10/18/09/16/bedroom-5664221_1280.jpg" alt="Triple Room"></div>
              <span class="room-price shadow-lg">$90</span>
            </div>
            <div class="card-body d-flex flex-column">
              <h4 class="card-title text-white serif-font mb-3">Triple Room</h4>
              <p class="card-text text-muted mb-4">Ideal for small groups or friends. Spacious, well-lit, and designed
                for shared comfort.</p>
              <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i
                      class="fas fa-user-friends me-2" style="color: var(--gold-accent);"></i> 3 Guests</span>
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-bed me-2"
                      style="color: var(--gold-accent);"></i> 3 Beds</span>
                </div>
                <button class="btn btn-primary w-100 py-2 rounded-pill" onclick="startBooking('triple', 90)">Book
                  Now</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Family Room -->
        <div class="col-md-6 col-lg-4 fade-in room-item">
          <div class="card room-card h-100">
            <div class="position-relative">
              <div class="room-img-container"><img
                  src="https://cdn.pixabay.com/photo/2019/08/19/13/58/bed-4416515_1280.jpg" alt="Family Room"></div>
              <span class="room-price shadow-lg">$120</span>
            </div>
            <div class="card-body d-flex flex-column">
              <h4 class="card-title text-white serif-font mb-3">Family Room</h4>
              <p class="card-text text-muted mb-4">Large room perfect for families. Includes multiple beds and extra
                space for children.</p>
              <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-users me-2"
                      style="color: var(--gold-accent);"></i> 4+ Guests</span>
                  <span class="badge bg-dark text-white p-2 px-3 border border-secondary"><i class="fas fa-bed me-2"
                      style="color: var(--gold-accent);"></i> Multiple Beds</span>
                </div>
                <button class="btn btn-primary w-100 py-2 rounded-pill" onclick="startBooking('family', 120)">Book
                  Now</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Booking Section -->
  <section id="booking-section" class="py-5" style="background-color: var(--background);">
    <div class="container py-5">
      <h2 class="section-title text-center serif-font">Book Your Stay</h2>

      <div class="row">
        <div class="col-lg-8 mx-auto">
          <div class="booking-form fade-in">
            <div class="step-indicator mb-5">
              <div class="step active" id="indicator1">
                <div class="step-circle shadow-lg">1</div>
                <div class="step-label">Details</div>
              </div>
              <div class="step-line"></div>
              <div class="step" id="indicator2">
                <div class="step-circle shadow-lg">2</div>
                <div class="step-label">Room</div>
              </div>
              <div class="step-line"></div>
              <div class="step" id="indicator3">
                <div class="step-circle shadow-lg">3</div>
                <div class="step-label">Payment</div>
              </div>
            </div>

            <form id="bookingForm" action="api/process_payment.php" method="POST">
              <!-- Step 1: Personal Details -->
              <div class="form-step active" id="step1">
                <div class="d-flex align-items-center mb-4">
                  <div class="step-number me-3">1</div>
                  <h4 class="mb-0 text-white serif-font">Personal Information</h4>
                </div>
                <div class="space-y-4">
                  <div class="mb-4">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control form-control-lg" name="guest_name" id="fullName"
                      placeholder="Enter your full name" required>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" class="form-control form-control-lg" name="guest_phone" id="phoneNumber"
                      placeholder="e.g. +255 700 000 000" required>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control form-control-lg" name="guest_email" id="email"
                      placeholder="your@email.com" required>
                  </div>
                  <div class="mt-5 text-end">
                    <button type="button" class="btn btn-primary px-5 py-3 next-step rounded-pill fw-bold"
                      data-step="1">Continue to Room Selection <i class="fas fa-arrow-right ms-2"></i></button>
                  </div>
                </div>
              </div>

              <!-- Step 2: Room Selection -->
              <div class="form-step" id="step2">
                <div class="d-flex align-items-center mb-4">
                  <div class="step-number me-3">2</div>
                  <h4 class="mb-0 text-white serif-font">Room & Facility Selection</h4>
                </div>
                <div class="space-y-4">
                  <div class="mb-4">
                    <label class="form-label">Choose Facility</label>
                    <select class="form-select form-select-lg" name="facility" id="facility" required>
                      <option value="jbg-house">JBG House Home Stays</option>
                      <option value="jbg-executive">JBG Executive Lodge</option>
                    </select>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Room Type</label>
                    <select class="form-select form-select-lg" name="room_type" id="roomType" required>
                      <option value="single">Single Room ($55/night)</option>
                      <option value="double">Double Room ($75/night)</option>
                      <option value="triple">Triple Room ($90/night)</option>
                      <option value="family">Family Room ($120/night)</option>
                    </select>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Check In Date</label>
                    <div class="input-group input-group-lg">
                      <span class="input-group-text bg-dark border-secondary"><i class="fas fa-calendar-alt"
                          style="color: var(--gold-accent);"></i></span>
                      <input type="text" class="form-control date-picker" name="check_in" id="checkInDate"
                        placeholder="Select check-in date" required>
                    </div>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Check Out Date</label>
                    <div class="input-group input-group-lg">
                      <span class="input-group-text bg-dark border-secondary"><i class="fas fa-calendar-alt"
                          style="color: var(--gold-accent);"></i></span>
                      <input type="text" class="form-control date-picker" name="check_out" id="checkOutDate"
                        placeholder="Select check-out date" required>
                    </div>
                  </div>
                  <div class="mt-5 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary px-4 py-2 prev-step rounded-pill"
                      data-step="2"><i class="fas fa-arrow-left me-2"></i> Back</button>
                    <button type="button" class="btn btn-primary px-5 py-3 next-step rounded-pill fw-bold"
                      data-step="2">Continue to Payment <i class="fas fa-arrow-right ms-2"></i></button>
                  </div>
                </div>
              </div>

              <!-- Step 3: Payment -->
              <div class="form-step" id="step3">
                <div class="d-flex align-items-center mb-4">
                  <div class="step-number me-3">3</div>
                  <h4 class="mb-0 serif-font">Summary & Secure Payment</h4>
                </div>
                <div class="space-y-4">
                  <div class="mb-4">
                    <label class="form-label">Payment Method</label>
                    <select class="form-select form-select-lg" name="payment_method" id="paymentMethod" required>
                      <option value="mobile">Mobile Money</option>
                      <option value="bank">Bank Transfer</option>
                    </select>
                  </div>
                  <div id="methodDetails" class="payment-info mb-4">
                    <!-- dynamic content inserted here -->
                    <small class="text-muted">Select a payment method to see instructions.</small>
                  </div>
                  <div class="card mb-4 border-0"
                    style="background: rgba(198, 164, 92, 0.05); border: 1px solid var(--gold-accent) !important;">
                    <div class="card-body p-4 text-center">
                      <h6 class="text-muted text-uppercase mb-2" style="font-size: 0.75rem; letter-spacing: 1.5px;">
                        Estimated Total</h6>
                      <h2 class="fw-bold mb-0 serif-font" id="summaryTotal">$0.00</h2>
                    </div>
                  </div>
                  <div class="alert alert-dark border-secondary mb-4 p-4" style="background-color: #14100D;">
                    <div class="d-flex">
                      <i class="fas fa-lock me-3 mt-1" style="color: var(--gold-accent);"></i>
                      <small class="text-muted" id="paymentAlertText">You will be redirected to our secure payment partner, <strong>PesaPal</strong>, to complete your booking. Your connection is encrypted and secure.</small>
                    </div>
                  </div>
                  <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow-lg rounded-pill"
                    style="font-size: 1.1rem; letter-spacing: 1px;" id="completeBookingBtn">COMPLETE SECURE BOOKING</button>
                  <div class="text-center mt-4">
                    <button type="button" class="btn btn-link text-muted text-decoration-none prev-step"
                      data-step="3"><i class="fas fa-arrow-left me-1"></i> Change Booking Details</button>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact / Location Section -->
  <section id="contact-section" class="py-5" style="background-color: var(--input-bg);">
    <div class="container py-5">
      <h2 class="section-title text-center serif-font">Find Us</h2>
      <div class="row g-4">
        <div class="col-lg-6">
          <!-- Google Maps Embed for Njiro Arusha -->
          <div class="card h-100 border-secondary shadow-custom rounded-custom overflow-hidden">
            <iframe
              src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15931.298282361664!2d36.6830!3d-3.3869!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x18371c66d213941d%3A0xe54792667104d49d!2sNjiro%2C%20Arusha%2C%20Tanzania!5e0!3m2!1sen!2sus!4v1709855555555!5m2!1sen!2sus"
              width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy"
              referrerpolicy="no-referrer-when-downgrade">
            </iframe>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card h-100 p-5 border-0 shadow-custom" style="background-color: var(--card-bg);">
            <h4 class="serif-font mb-4">Contact Information</h4>
            <p class="text-muted">We are located in the peaceful Njiro district of Arusha.</p>

            <div class="d-flex mb-4 align-items-center">
              <i class="fas fa-map-marker-alt fa-lg me-3" style="color: var(--gold-accent);"></i>
              <span class="text-muted">Njiro Msolla Road, Arusha Tanzania</span>
            </div>
            <div class="d-flex mb-4 align-items-center">
              <i class="fas fa-phone-alt fa-lg me-3" style="color: var(--gold-accent);"></i>
              <span class="text-muted">+255 786 045 145 / +255 682 376 821</span>
            </div>
            <div class="d-flex mb-4 align-items-center">
              <i class="fas fa-envelope fa-lg me-3" style="color: var(--gold-accent);"></i>
              <span class="text-muted">info@jbghouse.com</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="pt-5 pb-4 text-center">
    <div class="container">
      <p class="text-muted small"><b>&copy; 2025 JBG House Stays. Located in Njiro Arusha (Msolla Road).</b></p>
      <div class="social-media-links mt-3">
        <a href="https://www.facebook.com/jbgstays" target="_blank" rel="noopener noreferrer" class="social-icon" title="Follow us on Facebook">
          <i class="fab fa-facebook"></i>
        </a>
        <a href="https://www.instagram.com/jbgstays" target="_blank" rel="noopener noreferrer" class="social-icon" title="Follow us on Instagram">
          <i class="fab fa-instagram"></i>
        </a>
        <a href="https://x.com/jbgstays" target="_blank" rel="noopener noreferrer" class="social-icon" title="Follow us on X">
          <i class="fab fa-x"></i>
        </a>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      flatpickr(".date-picker", { minDate: "today", dateFormat: "Y-m-d" });

      // Form Steps Logic
      const nextStepBtns = document.querySelectorAll('.next-step');
      const prevStepBtns = document.querySelectorAll('.prev-step');
      const steps = document.querySelectorAll('.step');

      nextStepBtns.forEach(btn => {
        btn.addEventListener('click', function () {
          const current = parseInt(this.getAttribute('data-step'));
          const next = current + 1;

          // Smooth drawer transition
          document.getElementById('step' + current).classList.remove('active');

          // Delay for smooth transition or overlap? Let's do instant class swap for max-height sync
          setTimeout(() => {
            document.getElementById('step' + next).classList.add('active');
            document.getElementById('step' + next).scrollIntoView({ behavior: 'smooth', block: 'start' });
          }, 100);

          steps[current - 1].classList.remove('active');
          steps[current - 1].classList.add('completed');
          steps[next - 1].classList.add('active');
          if (next === 3) updateSummary();
        });
      });

      prevStepBtns.forEach(btn => {
        btn.addEventListener('click', function () {
          const current = parseInt(this.getAttribute('data-step'));
          const prev = current - 1;

          document.getElementById('step' + current).classList.remove('active');

          setTimeout(() => {
            document.getElementById('step' + prev).classList.add('active');
            document.getElementById('step' + prev).scrollIntoView({ behavior: 'smooth', block: 'start' });
          }, 100);

          steps[current - 1].classList.remove('active');
          steps[prev - 1].classList.remove('completed');
          steps[prev - 1].classList.add('active');
        });
      });

      // Auto-close mobile menu when a link is clicked
      const navLinks = document.querySelectorAll('.nav-link');
      const navbarCollapse = document.getElementById('navbarNav');
      const sidebar = document.getElementById('sidebar');
      const backdrop = document.getElementById('sidebarBackdrop');

      // Bootstrap Collapse instance
      const bsCollapse = new bootstrap.Collapse(navbarCollapse, { toggle: false });

      navLinks.forEach(link => {
        link.addEventListener('click', () => {
          // Close Bootstrap navbar if open
          if (navbarCollapse.classList.contains('show')) {
            bsCollapse.hide();
          }

          // Close Sidebar if open
          if (sidebar && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
            if (backdrop) backdrop.classList.remove('active');
          }
        });
      });

      // Also ensure sidebar backdrop closes the sidebar
      if (backdrop) {
        backdrop.addEventListener('click', () => {
          sidebar.classList.remove('active');
          backdrop.classList.remove('active');
        });
      }

      function updateSummary() {
        const type = document.getElementById('roomType').value;
        const facility = document.getElementById('facility').value;
        const checkIn = document.getElementById('checkInDate').value;
        const checkOut = document.getElementById('checkOutDate').value;
        let price = 0;

        if (type === 'single') price = 55;
        if (type === 'double') price = 75;
        if (type === 'triple') price = 90;
        if (type === 'family') price = 120;

        let nights = 1;
        if (checkIn && checkOut) {
          const d1 = new Date(checkIn);
          const d2 = new Date(checkOut);
          const diff = d2 - d1;
          nights = Math.ceil(diff / (1000 * 60 * 60 * 24));
          if (nights < 1) nights = 1;
        }

        document.getElementById('summaryTotal').innerText = "$" + (price * nights).toLocaleString() + " (" + nights + " night" + (nights > 1 ? 's' : '') + ")";
      }

      // payment method dropdown behavior
      const completeBtn = document.getElementById('completeBookingBtn');
      const paymentSelect = document.getElementById('paymentMethod');
      if (paymentSelect) {
        paymentSelect.addEventListener('change', function () {
          const alertText = document.getElementById('paymentAlertText');
          const details = document.getElementById('methodDetails');
          if (this.value === 'mobile') {
            alertText.innerHTML = 'You will be redirected to our secure payment partner, <strong>PesaPal</strong>, to complete your booking. Your connection is encrypted and secure.';
            if (completeBtn) completeBtn.textContent = 'COMPLETE SECURE BOOKING';
            details.innerHTML = `
              <small class="text-muted">Enter your mobile number below:</small>
              <div class="mt-2">
                <input type="tel" class="form-control" name="mobile_number" placeholder="e.g. +255 700 000 000" required>
              </div>
            `;
          } else {
            alertText.innerHTML = 'After submitting, you will receive bank transfer instructions via email. Please complete payment using your booking reference.';
            if (completeBtn) completeBtn.textContent = 'SUBMIT & GET BANK DETAILS';
            details.innerHTML = `
              <small class="text-muted">Provide card details for bank processing:</small>
              <div class="mt-2">
                <input type="text" class="form-control mb-2" name="card_number" placeholder="xxxx xxxx xxxx xxxx" pattern="\d{13,19}" required>
                <input type="text" class="form-control" name="card_cvv" placeholder="CVV" pattern="\d{3,4}" required>
              </div>
            `;
          }
        });
        paymentSelect.dispatchEvent(new Event('change'));
      }

      const quickSelect = document.getElementById('quickPaymentMethod');
      if (quickSelect) {
        quickSelect.addEventListener('change', function () {
          const details = document.getElementById('quickMethodDetails');
          if (this.value === 'mobile') {
            details.innerHTML = `
              <small class="text-muted">Mobile money via PesaPal will be used; you will be redirected.</small>
              <div class="mt-2">
                <input type="tel" class="form-control" name="mobile_number" placeholder="e.g. +255 700 000 000" required>
              </div>
            `;
          } else {
            details.innerHTML = `
              <small class="text-muted">Provide card details:</small>
              <div class="mt-2">
                <input type="text" class="form-control mb-2" name="card_number" placeholder="xxxx xxxx xxxx xxxx" pattern="\d{13,19}" required>
                <input type="text" class="form-control" name="card_cvv" placeholder="CVV" pattern="\d{3,4}" required>
              </div>
            `;
          }
        });
        quickSelect.dispatchEvent(new Event('change'));
      }
    });

    function startBooking(type, price) {
      document.getElementById('roomType').value = type.toLowerCase();
      document.getElementById('booking-section').scrollIntoView({ behavior: 'smooth' });
    }

    // Quick Booking Flow Logic
    const quickStep1 = document.getElementById('quickStep1');
    const quickStep2 = document.getElementById('quickStep2');
    const btnNext = document.getElementById('nextToQuickStep2');
    const btnBack = document.getElementById('backToQuickStep1');

    btnNext.addEventListener('click', function () {
      // Basic validation for Step 1
      const inputs = quickStep1.querySelectorAll('input[required], select[required]');
      let valid = true;
      inputs.forEach(input => {
        if (!input.value) {
          input.classList.add('is-invalid');
          valid = false;
        } else {
          input.classList.remove('is-invalid');
        }
      });

      if (valid) {
        quickStep1.classList.remove('active');
        quickStep2.classList.add('active');
      }
    });

    btnBack.addEventListener('click', function () {
      quickStep2.classList.remove('active');
      quickStep1.classList.add('active');
    });

    // Quick Booking Form Submission
    document.getElementById('quickBookingForm').addEventListener('submit', function () {
      document.getElementById('loadingSpinner').classList.add('show');
    });
  </script>
</body>

</html>