<?php
// Determine correct path to config.php
$config_path = __DIR__ . '/config.php';
if (!file_exists($config_path)) {
    $config_path = __DIR__ . '/includes/config.php';
}
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    die('Configuration file not found.');
}

// Fetch statistics
$total_reports = 0;
$verified_reports = 0;
$total_users = 0;

if (isset($conn)) {
    $result = $conn->query("SELECT COUNT(*) as count FROM reports");
    if ($result) {
        $total_reports = $result->fetch_assoc()['count'];
    }
    $result = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status IN ('verified_true','verified_false')");
    if ($result) {
        $verified_reports = $result->fetch_assoc()['count'];
    }
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    if ($result) {
        $total_users = $result->fetch_assoc()['count'];
    }
}

$expert_fact_checkers = 50;
$citizens_reached = 100000;

$page_title = 'About Us';
include 'includes/header.php';   // This outputs the <head> and starts <body>
?>

<!-- Tailwind CSS & Lucide Icons -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>

<!-- Re‑apply the original site CSS to restore navbar appearance -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">

<style>
    /* Override any existing backgrounds for the full-width sections */
    body {
        background: white !important;
    }
    main, .container {
        background: transparent !important;
        max-width: none !important;
        padding: 0 !important;
    }

    /* Custom animations */
    .fade-up {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.6s ease, transform 0.6s ease;
    }
    .fade-up.visible {
        opacity: 1;
        transform: translateY(0);
    }
    .scale-in {
        opacity: 0;
        transform: scale(0.9);
        transition: opacity 0.5s ease, transform 0.5s ease;
    }
    .scale-in.visible {
        opacity: 1;
        transform: scale(1);
    }
    .counter {
        display: inline-block;
    }
</style>

<?php
// Close the container that was opened in header.php to allow full‑width sections
echo '</div></main>';
?>

<!-- Hero Section – Light gradient background -->
<section class="relative min-h-[60vh] flex items-center justify-center overflow-hidden bg-gradient-to-br from-amber-50 via-white to-yellow-50">
    <div class="absolute inset-0 opacity-5" style="background-image: radial-gradient(circle at 20% 40%, rgba(0,0,0,0.05) 1px, transparent 1px); background-size: 20px 20px;"></div>
    <div class="relative z-10 max-w-4xl mx-auto px-4 text-center">
        <h1 class="text-4xl md:text-6xl lg:text-7xl font-bold text-gray-900 tracking-tight mb-4 fade-up">
            About <span class="text-yellow-600">Truth Check</span>
        </h1>
        <p class="text-xl md:text-2xl text-gray-600 max-w-2xl mx-auto font-medium leading-relaxed fade-up" style="transition-delay:0.2s">
            Empowering Nepal with truth – one report at a time.
        </p>
        <div class="mt-8 flex justify-center fade-up" style="transition-delay:0.8s">
            <div class="w-1 h-12 rounded-full bg-gradient-to-b from-yellow-500/50 to-transparent"></div>
        </div>
    </div>
</section>

<!-- Mission / Vision / Impact Cards -->
<section class="py-16 bg-white relative z-20 -mt-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-md hover:bg-gray-50 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl group fade-up">
                <div class="w-14 h-14 rounded-full bg-yellow-50 flex items-center justify-center mb-4 group-hover:bg-yellow-100 transition-colors mx-auto md:mx-0">
                    <i data-lucide="target" class="w-7 h-7 text-yellow-600"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-3 text-center md:text-left">Our Mission</h2>
                <p class="text-gray-600 leading-relaxed text-center md:text-left">To provide a simple, accessible platform where Nepali citizens can report suspicious news and help fact-checkers verify information quickly, reducing the spread of misinformation.</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-md hover:bg-gray-50 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl group fade-up" style="transition-delay:0.1s">
                <div class="w-14 h-14 rounded-full bg-yellow-50 flex items-center justify-center mb-4 group-hover:bg-yellow-100 transition-colors mx-auto md:mx-0">
                    <i data-lucide="eye" class="w-7 h-7 text-yellow-600"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-3 text-center md:text-left">Our Vision</h2>
                <p class="text-gray-600 leading-relaxed text-center md:text-left">A digitally literate Nepal where truth prevails and misinformation no longer threatens social harmony, public health, or democratic processes.</p>
            </div>
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-md hover:bg-gray-50 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl group fade-up" style="transition-delay:0.2s">
                <div class="w-14 h-14 rounded-full bg-yellow-50 flex items-center justify-center mb-4 group-hover:bg-yellow-100 transition-colors mx-auto md:mx-0">
                    <i data-lucide="trending-up" class="w-7 h-7 text-yellow-600"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-3 text-center md:text-left">Our Impact</h2>
                <p class="text-gray-600 leading-relaxed text-center md:text-left">We're building a community-driven movement to restore trust in information. Join thousands of Nepalis fighting fake news every day.</p>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<!-- Stats Section – Light background, consistent with other sections -->
<section class="py-20 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-16 text-center tracking-tight fade-up">Truth Check in Numbers</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 md:gap-12">
            <div class="text-center scale-in">
                <div class="text-4xl md:text-5xl font-bold text-yellow-600 mb-2 tracking-tight">
                    <span class="counter" data-target="<?php echo $total_reports; ?>">0</span>+
                </div>
                <div class="text-sm md:text-base font-medium text-gray-600 uppercase tracking-wider">Reports Submitted</div>
            </div>
            <div class="text-center scale-in" style="transition-delay:0.1s">
                <div class="text-4xl md:text-5xl font-bold text-yellow-600 mb-2 tracking-tight">
                    <span class="counter" data-target="<?php echo $verified_reports; ?>">0</span>+
                </div>
                <div class="text-sm md:text-base font-medium text-gray-600 uppercase tracking-wider">Facts Verified</div>
            </div>
            <div class="text-center scale-in" style="transition-delay:0.2s">
                <div class="text-4xl md:text-5xl font-bold text-yellow-600 mb-2 tracking-tight">
                    <span class="counter" data-target="<?php echo $expert_fact_checkers; ?>">0</span>+
                </div>
                <div class="text-sm md:text-base font-medium text-gray-600 uppercase tracking-wider">Expert Fact-Checkers</div>
            </div>
            <div class="text-center scale-in" style="transition-delay:0.3s">
                <div class="text-4xl md:text-5xl font-bold text-yellow-600 mb-2 tracking-tight">
                    <span class="counter" data-target="<?php echo $citizens_reached; ?>">0</span>+
                </div>
                <div class="text-sm md:text-base font-medium text-gray-600 uppercase tracking-wider">Citizens Reached</div>
            </div>
        </div>
    </div>
</section>

<!-- Why Truth Check -->
<section class="py-20 bg-gray-50">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white border border-gray-200 rounded-3xl p-8 md:p-12 lg:p-16 shadow-xl fade-up">
            <h2 class="text-3xl md:text-4xl font-bold text-yellow-600 mb-8 tracking-tight">Why Truth Check?</h2>
            <div class="space-y-6 text-lg text-gray-600 leading-relaxed">
                <p>Truth Check is a web-based platform designed to help control the spread of false information in Nepal. With the rapid growth of social media and online news, misinformation has become a serious issue, affecting public opinion, creating social discord, and undermining trust in media.</p>
                <p>Our mission is to provide a simple, accessible, and centralized system where users can report suspicious news, attach evidence, and track the verification process. By empowering the public and supporting fact-checkers, we aim to reduce the impact of fake news and promote a safer digital environment.</p>
            </div>
        </div>
    </div>
</section>

<!-- Key Features -->
<section class="py-24 bg-white border-y border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-16 text-center fade-up">Key Features</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php
            $features = [
                ['flag', 'Report Suspicious News', 'Submit reports with evidence – links, screenshots, and descriptions.'],
                ['check-circle', 'Track Verification', 'Follow the status of your reports from pending to verified.'],
                ['message-circle', 'Community Discussions', 'Comment, like, and dislike on verified reports.'],
                ['shield-check', 'Admin Panel', 'Efficient verification and management by our team.'],
                ['bell', 'Email Notifications', 'Get updates when your report status changes.'],
                ['search', 'Advanced Search', 'Filter reports by category, keyword, or status.']
            ];
            $delay = 0.1;
            foreach ($features as $feature) {
                echo '<div class="bg-white border border-gray-200 rounded-2xl p-8 text-center shadow-md hover:bg-gray-50 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg group fade-up" style="transition-delay:' . $delay . 's">
                        <div class="w-16 h-16 mx-auto rounded-full bg-yellow-50 flex items-center justify-center mb-6 group-hover:bg-yellow-100 transition-colors">
                            <i data-lucide="' . $feature[0] . '" class="w-8 h-8 text-yellow-600"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-3">' . $feature[1] . '</h3>
                        <p class="text-gray-600 leading-relaxed">' . $feature[2] . '</p>
                    </div>';
                $delay += 0.1;
            }
            ?>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-24 bg-gray-50 border-y border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4 fade-up">How It Works</h2>
            <p class="text-gray-600 max-w-2xl mx-auto fade-up" style="transition-delay:0.1s">Our community-driven approach ensures that suspicious claims are quickly identified, thoroughly investigated, and transparently resolved.</p>
        </div>
        <div class="relative">
            <div class="hidden md:block absolute top-12 left-[10%] right-[10%] h-0.5 bg-gray-200 z-0"></div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 md:gap-6 relative z-10">
                <div class="flex flex-col items-center text-center fade-up" style="transition-delay:0.2s">
                    <div class="w-24 h-24 rounded-full bg-white border-4 border-gray-200 shadow-md flex items-center justify-center mb-6 relative">
                        <div class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-yellow-500 text-gray-900 font-bold flex items-center justify-center text-sm shadow-lg">1</div>
                        <i data-lucide="search" class="w-10 h-10 text-yellow-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Spot Suspicious News</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">Find a claim, image, or video on social media that seems questionable or lacks credible sources.</p>
                </div>
                <div class="flex flex-col items-center text-center fade-up" style="transition-delay:0.3s">
                    <div class="w-24 h-24 rounded-full bg-white border-4 border-gray-200 shadow-md flex items-center justify-center mb-6 relative">
                        <div class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-yellow-500 text-gray-900 font-bold flex items-center justify-center text-sm shadow-lg">2</div>
                        <i data-lucide="file-text" class="w-10 h-10 text-yellow-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Submit a Report</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">Use our simple reporting tool to submit the link or upload the media. Provide any context you have.</p>
                </div>
                <div class="flex flex-col items-center text-center fade-up" style="transition-delay:0.4s">
                    <div class="w-24 h-24 rounded-full bg-white border-4 border-gray-200 shadow-md flex items-center justify-center mb-6 relative">
                        <div class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-yellow-500 text-gray-900 font-bold flex items-center justify-center text-sm shadow-lg">3</div>
                        <i data-lucide="shield-check" class="w-10 h-10 text-yellow-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Expert Verification</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">Our network of trained fact-checkers and journalists investigate the claim using verified methodologies.</p>
                </div>
                <div class="flex flex-col items-center text-center fade-up" style="transition-delay:0.5s">
                    <div class="w-24 h-24 rounded-full bg-white border-4 border-gray-200 shadow-md flex items-center justify-center mb-6 relative">
                        <div class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-yellow-500 text-gray-900 font-bold flex items-center justify-center text-sm shadow-lg">4</div>
                        <i data-lucide="check-circle" class="w-10 h-10 text-yellow-600"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Truth Published</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">We publish a detailed report with a clear verdict (True, False, Misleading) and share it with the community.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Core Values -->
<section class="py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4 fade-up">Our Core Values</h2>
            <p class="text-gray-600 max-w-2xl mx-auto fade-up" style="transition-delay:0.1s">The principles that guide our fact-checking process and community engagement.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php
            $values = [
                ['search', 'Transparency', 'We openly share our methodology, sources, and funding. Every fact-check includes links to primary evidence.'],
                ['check-square', 'Accuracy', 'We prioritize getting it right over getting it fast. Our multi-step verification ensures high standards.'],
                ['users', 'Community', 'We believe fighting misinformation is a collective effort. We empower citizens to be active participants.'],
                ['flag', 'Independence', 'We operate free from political or corporate influence. Our allegiance is strictly to the facts.'],
                ['unlock', 'Accessibility', 'We present complex information in clear, simple language. Truth should be understood by everyone.'],
                ['scale', 'Accountability', 'We hold ourselves to the same standards we expect from others. If we make a mistake, we correct it.']
            ];
            $delay = 0.2;
            foreach ($values as $value) {
                echo '<div class="bg-white shadow-sm border border-gray-100 border-l-4 border-l-yellow-500 p-8 rounded-r-xl hover:bg-gray-50 transition-colors fade-up" style="transition-delay:' . $delay . 's">
                        <i data-lucide="' . $value[0] . '" class="text-yellow-600 w-8 h-8 mb-5"></i>
                        <h3 class="text-gray-900 font-bold text-xl mb-3">' . $value[1] . '</h3>
                        <p class="text-gray-600 leading-relaxed">' . $value[2] . '</p>
                    </div>';
                $delay += 0.1;
            }
            ?>
        </div>
    </div>
</section>

<!-- Team -->
<!-- Team -->
<section class="py-24 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-16 text-center fade-up">Meet Our Team</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 max-w-2xl mx-auto">
            <!-- Anusha Singh -->
            <div class="bg-white border border-gray-200 rounded-3xl p-8 text-center shadow-md hover:bg-gray-50 transition-all duration-300 hover:-translate-y-2 hover:shadow-lg fade-up" style="transition-delay:0.1s">
                <div class="w-24 h-24 mx-auto rounded-full overflow-hidden border-2 border-yellow-500 mb-6 bg-gray-100 flex items-center justify-center">
                    <img src="<?php echo BASE_URL; ?>assets/images/anu.jpeg" alt="Anusha Singh" class="w-full h-full object-cover" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-user-circle text-5xl text-yellow-600\'></i>'">
                </div>
                <h3 class="text-xl font-bold text-yellow-600 mb-2">Anusha Singh</h3>
                <p class="text-gray-600 mb-6 font-medium">Lead Developer & Fact Checker</p>
                <div class="flex justify-center space-x-4">
                    <a href="#" class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:text-yellow-600 transition-colors">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:text-yellow-600 transition-colors">
                        <i class="fab fa-github"></i>
                    </a>
                </div>
            </div>
            <!-- Nabinta Shrestha -->
            <div class="bg-white border border-gray-200 rounded-3xl p-8 text-center shadow-md hover:bg-gray-50 transition-all duration-300 hover:-translate-y-2 hover:shadow-lg fade-up" style="transition-delay:0.2s">
                <div class="w-24 h-24 mx-auto rounded-full overflow-hidden border-2 border-yellow-500 mb-6 bg-gray-100 flex items-center justify-center">
                    <img src="<?php echo BASE_URL; ?>assets/images/nabu.jpeg" alt="Nabinta Shrestha" class="w-full h-full object-cover" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-user-circle text-5xl text-yellow-600\'></i>'">
                </div>
                <h3 class="text-xl font-bold text-yellow-600 mb-2">Nabinta Shrestha</h3>
                <p class="text-gray-600 mb-6 font-medium">Lead Designer & Moderator</p>
                <div class="flex justify-center space-x-4">
                    <a href="#" class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:text-yellow-600 transition-colors">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500 hover:text-yellow-600 transition-colors">
                        <i class="fas fa-pen-fancy"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<!-- Call to Action (CTA) Section – Light yellowish gradient matching hero -->
<section class="py-20 bg-gradient-to-br from-amber-50 via-white to-yellow-50 border-t border-yellow-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="fade-up">
            <h2 class="text-3xl md:text-5xl font-bold text-gray-900 mb-6 tracking-tight">
                Join the Fight Against <span class="text-yellow-600">Misinformation</span>
            </h2>
            <p class="text-lg md:text-xl text-gray-600 mb-10 max-w-2xl mx-auto leading-relaxed">
                Be part of Nepal's largest fact-checking community. Report suspicious news, verify facts, and help build a more informed society.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="<?php echo BASE_URL; ?>post_report.php" class="w-full sm:w-auto px-8 py-4 rounded-full bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-bold text-lg transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1">
                    Report Now
                </a>
                <a href="<?php echo BASE_URL; ?>guidelines.php" class="w-full sm:w-auto px-8 py-4 rounded-full bg-transparent border-2 border-yellow-500 text-yellow-600 hover:bg-yellow-50 font-bold text-lg transition-all duration-300">
                    Learn More
                </a>
            </div>
        </div>
    </div>
</section>
<script>
    // Initialize Lucide icons
    lucide.createIcons();

    // Intersection Observer for fade-up and scale-in animations
    const animateElements = document.querySelectorAll('.fade-up, .scale-in');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    animateElements.forEach(el => observer.observe(el));

    // Animated counters
    const counters = document.querySelectorAll('.counter');
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const target = parseInt(el.getAttribute('data-target'), 10);
                if (isNaN(target)) return;
                let current = 0;
                const increment = target / 60;
                const updateCounter = () => {
                    current += increment;
                    if (current < target) {
                        el.textContent = Math.floor(current).toLocaleString();
                        requestAnimationFrame(updateCounter);
                    } else {
                        el.textContent = target.toLocaleString();
                    }
                };
                updateCounter();
                counterObserver.unobserve(el);
            }
        });
    }, { threshold: 0.5 });
    counters.forEach(counter => counterObserver.observe(counter));
</script>

<?php
// Reopen the container for the footer
echo '<main><div class="container">';
include 'includes/footer.php';
?>