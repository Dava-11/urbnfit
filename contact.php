<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
include 'includes/header.php';
?>
<main>
  <section class="contact-hero">
    <div class="contact-hero-content">
      <h1>CONTACT US</h1>
      <p>Get in touch with URBNFIT for any inquiries, collaborations, or support</p>
    </div>
  </section>

  <section class="contact-container">
    <div class="contact-info">
      <div class="contact-section">
        <h2>Get in Touch</h2>
        <p>We're here to help and answer any questions you might have. We look forward to hearing from you.</p>
      </div>

      <div class="contact-details">
        <div class="contact-item">
          <div class="contact-icon">
            <i class="fas fa-map-marker-alt"></i>
          </div>
          <div class="contact-text">
            <h3>Address</h3>
            <p>Jakarta, Indonesia<br>12345</p>
          </div>
        </div>

        <div class="contact-item">
          <div class="contact-icon">
            <i class="fas fa-phone"></i>
          </div>
          <div class="contact-text">
            <h3>Phone</h3>
            <p>+62 812-3456-7890<br>+62 813-9876-5432</p>
          </div>
        </div>

        <div class="contact-item">
          <div class="contact-icon">
            <i class="fas fa-envelope"></i>
          </div>
          <div class="contact-text">
            <h3>Email</h3>
            <p>info@urbnfit.com<br>support@urbnfit.com</p>
          </div>
        </div>

        <div class="contact-item">
          <div class="contact-icon">
            <i class="fas fa-clock"></i>
          </div>
          <div class="contact-text">
            <h3>Business Hours</h3>
            <p>Monday - Friday: 9:00 AM - 6:00 PM<br>Saturday: 10:00 AM - 4:00 PM<br>Sunday: Closed</p>
          </div>
        </div>
      </div>
    </div>

    <div class="contact-form-section">
      <div class="form-container">
        <h2>Send us a Message</h2>
        <form class="contact-form" action="#" method="POST">
          <div class="form-row">
            <div class="form-group">
              <label for="name">Name *</label>
              <input type="text" id="name" name="name" required>
            </div>
            <div class="form-group">
              <label for="email">Email *</label>
              <input type="email" id="email" name="email" required>
            </div>
          </div>
          
          <div class="form-group">
            <label for="subject">Subject *</label>
            <input type="text" id="subject" name="subject" required>
          </div>
          
          <div class="form-group">
            <label for="message">Message *</label>
            <textarea id="message" name="message" rows="5" required></textarea>
          </div>
          
          <button type="submit" class="submit-btn">Send Message</button>
        </form>
      </div>
    </div>
  </section>

  <section class="social-section">
    <div class="social-content">
      <h2>Follow Us</h2>
      <p>Stay connected with URBNFIT on social media for updates, promotions, and more!</p>
      <div class="social-links-large">
        <a href="#" target="_blank" class="social-link-large">
          <i class="fab fa-instagram"></i>
          <span>@urbnfit</span>
        </a>
        <a href="#" target="_blank" class="social-link-large">
          <i class="fab fa-whatsapp"></i>
          <span>+62 812-3456-7890</span>
        </a>
        <a href="#" target="_blank" class="social-link-large">
          <i class="fab fa-youtube"></i>
          <span>URBNFIT Official</span>
        </a>
        <a href="#" target="_blank" class="social-link-large">
          <i class="fab fa-facebook"></i>
          <span>URBNFIT Indonesia</span>
        </a>
      </div>
    </div>
  </section>
</main>

<?php include 'includes/footer.php'; ?>
