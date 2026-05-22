</main>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <h3><i class="fas fa-bolt"></i> Job<span>Pulse</span></h3>
                <p>Your gateway to the perfect career. Connect with top employers and find opportunities that match your skills.</p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>For Job Seekers</h4>
                <ul>
                    <li><a href="<?php echo $base ?? ''; ?>/user/jobs.php">Browse Jobs</a></li>
                    <li><a href="<?php echo $base ?? ''; ?>/register.php">Create Account</a></li>
                    <li><a href="<?php echo $base ?? ''; ?>/user/profile.php">Your Profile</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>For Employers</h4>
                <ul>
                    <li><a href="<?php echo $base ?? ''; ?>/employer/post-job.php">Post a Job</a></li>
                    <li><a href="<?php echo $base ?? ''; ?>/employer/applicants.php">View Applicants</a></li>
                    <li><a href="<?php echo $base ?? ''; ?>/register.php">Employer Signup</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Contact</h4>
                <ul>
                    <li><i class="fas fa-envelope"></i> info@jobpulse.com</li>
                    <li><i class="fas fa-phone"></i> +977-9800000000</li>
                    <li><i class="fas fa-map-marker-alt"></i> Kathmandu, Nepal</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> JobPulse. All rights reserved.</p>
        </div>
    </div>
</footer>

<script src="<?php echo $base ?? ''; ?>/js/script.js"></script>
</body>
</html>
