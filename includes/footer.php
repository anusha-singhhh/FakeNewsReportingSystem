        </div>
    </main>

    <footer class="bg-gray-800 pt-12 pb-6 border-t border-gray-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mb-8">
                <!-- Left Column: Brand & Social -->
                <div>
                    <a href="<?php echo BASE_URL; ?>index.php" class="text-2xl font-bold text-yellow-500 tracking-tight mb-3 inline-block">
                        <?php echo SITE_NAME; ?>
                    </a>
                    <p class="text-gray-400 text-sm max-w-md leading-relaxed mb-4">
                        Empowering Nepal with truth. A community-driven platform combating misinformation and promoting digital literacy.
                    </p>
                    <div class="flex space-x-3">
                        <a href="#" class="text-gray-400 hover:text-yellow-500 transition-colors">
                            <i class="fab fa-twitter text-lg"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-yellow-500 transition-colors">
                            <i class="fab fa-facebook text-lg"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-yellow-500 transition-colors">
                            <i class="fab fa-instagram text-lg"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-yellow-500 transition-colors">
                            <i class="fas fa-envelope text-lg"></i>
                        </a>
                    </div>
                </div>

                <!-- Right Column: Links -->
                <div>
                    <div class="grid grid-cols-2 gap-8">
                        <div>
                            <h3 class="text-gray-300 text-sm font-semibold mb-3 tracking-wider uppercase">Platform</h3>
                            <ul class="space-y-2">
                                <li><a href="<?php echo BASE_URL; ?>index.php" class="text-gray-400 text-sm hover:text-yellow-500 transition-colors">Home</a></li>
                                <li><a href="<?php echo BASE_URL; ?>about.php" class="text-gray-400 text-sm hover:text-yellow-500 transition-colors">About Us</a></li>
                                <li><a href="<?php echo BASE_URL; ?>guidelines.php" class="text-gray-400 text-sm hover:text-yellow-500 transition-colors">Guidelines</a></li>
                                <li><a href="<?php echo BASE_URL; ?>post_report.php" class="text-gray-400 text-sm hover:text-yellow-500 transition-colors">Submit Report</a></li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="text-gray-300 text-sm font-semibold mb-3 tracking-wider uppercase">Legal</h3>
                            <ul class="space-y-2">
                                <li><span class="text-gray-400 text-sm">Privacy Policy</span></li>
                                <li><span class="text-gray-400 text-sm">Terms of Service</span></li>
                                <li><span class="text-gray-400 text-sm">Methodology</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-700 pt-6 flex flex-col md:flex-row justify-between items-center">
                <p class="text-gray-500 text-xs mb-3 md:mb-0">
                    &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.
                </p>
                <p class="text-gray-500 text-xs">Built for a more informed society.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>