<?php
require_once 'includes/config.php';
$page_title = 'Community Guidelines';
include 'includes/header.php';   // Opens <main><div class="container">

// Close container to allow full-width sections
echo '</div></main>';
?>

<!-- Tailwind CSS & Lucide Icons -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">

<style>
    body { 
        background: white !important;
        background-image:none !important
 }

    main, .container { background: transparent !important; max-width: none !important; padding: 0 !important; }
    .fade-up {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.6s ease, transform 0.6s ease;
    }
    .fade-up.visible { opacity: 1; transform: translateY(0); }
    i[data-lucide] { display: inline-block; width: 1.25rem; height: 1.25rem; stroke-width: 1.5; }
</style>

<!-- Hero Section – Light gradient, proper spacing -->
<section class="relative min-h-[50vh] flex items-center justify-center overflow-hidden bg-gradient-to-br from-amber-50 via-white to-yellow-50 pt-20 pb-12">
    <div class="absolute inset-0 opacity-5" style="background-image: radial-gradient(circle at 20% 40%, rgba(0,0,0,0.05) 1px, transparent 1px); background-size: 20px 20px;"></div>
    <div class="relative z-10 max-w-4xl mx-auto px-4 text-center">
        <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 tracking-tight mb-4 fade-up">
            Community <span class="text-yellow-600">Guidelines</span>
        </h1>
        <p class="text-xl md:text-2xl text-gray-600 max-w-2xl mx-auto font-medium leading-relaxed fade-up" style="transition-delay:0.2s">
            Together, we keep <?php echo SITE_NAME; ?> a safe and trustworthy space.
        </p>
    </div>
</section>

<!-- Introduction Card -->
<section class="py-12 bg-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm fade-up">
            <p class="text-gray-600 text-lg leading-relaxed text-center">
                To ensure a safe and respectful environment for everyone, please follow these guidelines when using <?php echo SITE_NAME; ?>. Violations may result in content removal or account suspension.
            </p>
        </div>
    </div>
</section>

<!-- Guidelines Grid (Cards) -->
<section class="py-12 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <!-- Reporting News -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 fade-up" style="transition-delay:0.1s">
                <div class="w-12 h-12 rounded-full bg-yellow-50 flex items-center justify-center mb-4">
                    <i data-lucide="flag" class="w-6 h-6 text-yellow-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-4">Reporting News</h3>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Only report content you genuinely believe may be false or misleading.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Provide as much evidence as possible (screenshots, links, descriptions).</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Do not submit personal attacks or hate speech.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Respect the privacy of individuals involved.</span></li>
                </ul>
            </div>

            <!-- Commenting -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 fade-up" style="transition-delay:0.2s">
                <div class="w-12 h-12 rounded-full bg-yellow-50 flex items-center justify-center mb-4">
                    <i data-lucide="message-circle" class="w-6 h-6 text-yellow-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-4">Commenting</h3>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Be respectful and constructive in your comments.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Avoid spam, offensive language, or harassment.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Stay on topic and contribute to the discussion.</span></li>
                </ul>
            </div>

            <!-- Verification Process -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 fade-up" style="transition-delay:0.3s">
                <div class="w-12 h-12 rounded-full bg-yellow-50 flex items-center justify-center mb-4">
                    <i data-lucide="shield-check" class="w-6 h-6 text-yellow-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-4">Verification Process</h3>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Reports are reviewed by our admin team.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Verification may take time depending on volume.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="check-circle" class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5"></i><span>Once verified, the status updates and is visible to all.</span></li>
                </ul>
            </div>

            <!-- Prohibited Content -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 fade-up" style="transition-delay:0.4s">
                <div class="w-12 h-12 rounded-full bg-yellow-50 flex items-center justify-center mb-4">
                    <i data-lucide="ban" class="w-6 h-6 text-yellow-600"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-4">Prohibited Content</h3>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="x-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i><span>Hate speech, discrimination, or incitement to violence.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="x-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i><span>Explicit or adult content.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="x-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i><span>Copyright-infringing material.</span></li>
                    <li class="flex items-start gap-2 text-gray-600"><i data-lucide="x-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i><span>Impersonation or false representation.</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Important Notice -->
<section class="py-16 bg-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-yellow-50 border-l-4 border-yellow-500 rounded-xl p-8 flex flex-col md:flex-row gap-6 items-start fade-up">
            <div class="flex-shrink-0"><i data-lucide="alert-triangle" class="w-10 h-10 text-yellow-600"></i></div>
            <div>
                <h4 class="text-xl font-bold text-gray-900 mb-2">Important</h4>
                <p class="text-gray-600 leading-relaxed">Violation of these guidelines may result in content removal, temporary suspension, or permanent account ban. We appreciate your cooperation in keeping <?php echo SITE_NAME; ?> a reliable platform for everyone.</p>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-20 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <div class="fade-up">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Ready to contribute?</h2>
            <p class="text-gray-600 text-lg mb-8">Start by reporting suspicious news or joining the discussion.</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="<?php echo BASE_URL; ?>post_report.php" class="inline-flex items-center px-6 py-3 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-semibold rounded-full transition-colors shadow-md">
                    <i data-lucide="flag" class="w-5 h-5 mr-2"></i> Report News
                </a>
                <a href="<?php echo BASE_URL; ?>register.php" class="inline-flex items-center px-6 py-3 bg-transparent border-2 border-yellow-500 text-yellow-600 hover:bg-yellow-50 font-semibold rounded-full transition-colors">
                    <i data-lucide="user-plus" class="w-5 h-5 mr-2"></i> Join Now
                </a>
            </div>
        </div>
    </div>
</section>

<script>
    lucide.createIcons();
    const animateElements = document.querySelectorAll('.fade-up');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    animateElements.forEach(el => observer.observe(el));
</script>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include 'includes/footer.php';
?>