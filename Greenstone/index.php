<?php
require_once __DIR__ . '/config.php';
$isLoggedIn = isLoggedIn();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Greenstone Finance | Sustainable Wealth Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        greenstone: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Custom styles for smooth animations */
        .fade-in-up {
            animation: fadeInUp 0.8s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }
        
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }

        /* Ensure content sits above canvas */
        #canvas-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            /* Subtle gradient overlay to ensure text readability if needed */
            background: linear-gradient(to bottom, rgba(255,255,255,0) 0%, rgba(255,255,255,0.8) 100%);
        }
    </style>
</head>
<body class="font-sans text-gray-800 bg-transparent antialiased relative">

    <!-- Three.js Background Container -->
    <div id="canvas-container"></div>

    <!-- Navigation -->
    <nav class="fixed w-full z-50 bg-white/80 backdrop-blur-md border-b border-greenstone-100 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <div class="flex-shrink-0 flex items-center gap-3 cursor-pointer" onclick="window.scrollTo(0,0)">
                    <img src="logo.png" alt="Greenstone Finance Logo" class="h-12 w-auto object-contain">
                    <span class="font-bold text-xl tracking-tight text-greenstone-900 hidden sm:block">Greenstone<span class="text-greenstone-600">Finance</span></span>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#services" class="text-gray-600 hover:text-greenstone-700 font-medium transition-colors">Services</a>
                    <a href="#about" class="text-gray-600 hover:text-greenstone-700 font-medium transition-colors">About Us</a>
                    <a href="#testimonials" class="text-gray-600 hover:text-greenstone-700 font-medium transition-colors">Testimonials</a>
                    <?php if ($isLoggedIn): ?>
                        <a href="dashboard.php" class="px-5 py-2.5 bg-greenstone-700 text-white font-medium rounded-full hover:bg-greenstone-800 transition-all shadow-md hover:shadow-lg transform hover:-translate-y-0.5">
                            Dashboard
                        </a>
                    <?php else: ?>
                        <a href="auth.php" class="text-gray-600 hover:text-greenstone-700 font-medium transition-colors">
                            Login
                        </a>
                        <a href="#contact" class="px-5 py-2.5 bg-greenstone-700 text-white font-medium rounded-full hover:bg-greenstone-800 transition-all shadow-md hover:shadow-lg transform hover:-translate-y-0.5">
                            Get Started
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-btn" class="text-gray-600 hover:text-greenstone-700 focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Panel -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-gray-100">
            <div class="px-4 pt-2 pb-6 space-y-1">
                <a href="#services" class="block px-3 py-3 text-base font-medium text-gray-700 hover:text-greenstone-700 hover:bg-greenstone-50 rounded-md">Services</a>
                <a href="#about" class="block px-3 py-3 text-base font-medium text-gray-700 hover:text-greenstone-700 hover:bg-greenstone-50 rounded-md">About Us</a>
                <a href="#testimonials" class="block px-3 py-3 text-base font-medium text-gray-700 hover:text-greenstone-700 hover:bg-greenstone-50 rounded-md">Testimonials</a>
                <div class="pt-4 space-y-2">
                    <?php if ($isLoggedIn): ?>
                        <a href="dashboard.php" class="block w-full text-center px-4 py-3 bg-greenstone-700 text-white font-medium rounded-lg hover:bg-greenstone-800">Dashboard</a>
                    <?php else: ?>
                        <a href="auth.php" class="block w-full text-center px-4 py-3 border border-greenstone-700 text-greenstone-700 font-medium rounded-lg hover:bg-greenstone-50">Login</a>
                        <a href="#contact" class="block w-full text-center px-4 py-3 bg-greenstone-700 text-white font-medium rounded-lg hover:bg-greenstone-800">Get Started</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden">
        <!-- Removed CSS gradient blobs to let Three.js shine -->
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="fade-in-up">
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-greenstone-100/80 backdrop-blur-sm text-greenstone-800 text-sm font-semibold mb-6">
                        <span class="w-2 h-2 rounded-full bg-greenstone-600 mr-2"></span>
                        Sustainable Investing for the Future
                    </div>
                    <h1 class="text-4xl lg:text-6xl font-bold text-gray-900 leading-tight mb-6">
                        Grow Your Wealth, <br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-greenstone-700 to-greenstone-500">Sustain the Planet.</span>
                    </h1>
                    <p class="text-lg text-gray-600 mb-8 max-w-lg leading-relaxed bg-white/50 backdrop-blur-sm p-2 rounded-lg">
                        Greenstone Finance combines expert financial planning with ethical investment strategies. We help you build a robust portfolio that aligns with your values.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="#contact" class="px-8 py-4 bg-greenstone-700 text-white font-semibold rounded-lg hover:bg-greenstone-800 transition-all shadow-lg hover:shadow-greenstone-200 text-center">
                            Schedule a Consultation
                        </a>
                        <a href="#services" class="px-8 py-4 bg-white/80 backdrop-blur-sm text-greenstone-700 border border-greenstone-200 font-semibold rounded-lg hover:bg-greenstone-50 transition-all text-center">
                            Explore Services
                        </a>
                    </div>
                    
                    <div class="mt-10 flex items-center gap-4 text-sm text-gray-500">
                        <div class="flex -space-x-2">
                            <div class="w-8 h-8 rounded-full bg-gray-200 border-2 border-white flex items-center justify-center text-xs font-bold text-gray-600">JD</div>
                            <div class="w-8 h-8 rounded-full bg-gray-300 border-2 border-white flex items-center justify-center text-xs font-bold text-gray-600">AS</div>
                            <div class="w-8 h-8 rounded-full bg-gray-400 border-2 border-white flex items-center justify-center text-xs font-bold text-gray-600">MR</div>
                        </div>
                        <p>Trusted by 2,000+ investors</p>
                    </div>
                </div>
                
                <div class="relative lg:h-[600px] flex items-center justify-center fade-in-up delay-200">
                    <!-- Decorative Graphic -->
                    <div class="relative w-full max-w-md aspect-square">
                        <!-- Removed absolute bg-greenstone-100 blob -->
                        <div class="absolute inset-8 bg-white/90 backdrop-blur-md rounded-2xl shadow-2xl p-8 flex flex-col justify-between border border-greenstone-50">
                            <!-- Mock Chart -->
                            <div class="space-y-4">
                                <div class="flex justify-between items-end">
                                    <div>
                                        <p class="text-sm text-gray-500">Total Balance</p>
                                        <p class="text-3xl font-bold text-gray-900">$124,500.00</p>
                                    </div>
                                    <div class="text-greenstone-600 font-semibold bg-greenstone-50 px-2 py-1 rounded text-sm">
                                        +12.5%
                                    </div>
                                </div>
                                <div class="h-48 flex items-end justify-between gap-2">
                                    <div class="w-full bg-greenstone-100 rounded-t-sm h-[40%]"></div>
                                    <div class="w-full bg-greenstone-200 rounded-t-sm h-[60%]"></div>
                                    <div class="w-full bg-greenstone-300 rounded-t-sm h-[50%]"></div>
                                    <div class="w-full bg-greenstone-400 rounded-t-sm h-[75%]"></div>
                                    <div class="w-full bg-greenstone-500 rounded-t-sm h-[65%]"></div>
                                    <div class="w-full bg-greenstone-600 rounded-t-sm h-[90%]"></div>
                                </div>
                            </div>
                            <!-- Mock Stats -->
                            <div class="grid grid-cols-2 gap-4 mt-6 pt-6 border-t border-gray-100">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase tracking-wide">ESG Score</p>
                                    <p class="text-xl font-bold text-greenstone-700">AAA</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase tracking-wide">Carbon Offset</p>
                                    <p class="text-xl font-bold text-greenstone-700">45 Tons</p>
                                </div>
                            </div>
                        </div>
                        <!-- Floating Card -->
                        <div class="absolute -bottom-6 -right-6 bg-white p-4 rounded-xl shadow-xl border border-gray-100 max-w-[200px]">
                            <div class="flex items-center gap-3">
                                <div class="bg-greenstone-100 p-2 rounded-full text-greenstone-600">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900">Goal Reached</p>
                                    <p class="text-xs text-gray-500">Retirement Fund</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-12 bg-greenstone-900/95 backdrop-blur-sm text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                <div>
                    <p class="text-4xl font-bold mb-2">$500M+</p>
                    <p class="text-greenstone-200 text-sm uppercase tracking-wider">Assets Managed</p>
                </div>
                <div>
                    <p class="text-4xl font-bold mb-2">2,400</p>
                    <p class="text-greenstone-200 text-sm uppercase tracking-wider">Happy Clients</p>
                </div>
                <div>
                    <p class="text-4xl font-bold mb-2">100%</p>
                    <p class="text-greenstone-200 text-sm uppercase tracking-wider">Carbon Neutral</p>
                </div>
                <div>
                    <p class="text-4xl font-bold mb-2">15 Yr</p>
                    <p class="text-greenstone-200 text-sm uppercase tracking-wider">Experience</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-24 bg-white/90 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <h2 class="text-greenstone-700 font-semibold tracking-wide uppercase text-sm mb-3">Our Expertise</h2>
                <h3 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Financial Solutions for a Greener Tomorrow</h3>
                <p class="text-gray-600">We offer a comprehensive suite of financial services designed to grow your wealth while respecting the environment.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <!-- Service 1 -->
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-xl hover:border-greenstone-200 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-greenstone-50 rounded-xl flex items-center justify-center text-greenstone-600 mb-6 group-hover:bg-greenstone-600 group-hover:text-white transition-colors">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h4 class="text-xl font-bold text-gray-900 mb-3">Sustainable Wealth Management</h4>
                    <p class="text-gray-600 leading-relaxed mb-4">Customized portfolios focusing on ESG (Environmental, Social, and Governance) criteria without compromising returns.</p>
                    <a href="#" class="text-greenstone-600 font-medium hover:text-greenstone-800 inline-flex items-center">Learn more <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></a>
                </div>

                <!-- Service 2 -->
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-xl hover:border-greenstone-200 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-greenstone-50 rounded-xl flex items-center justify-center text-greenstone-600 mb-6 group-hover:bg-greenstone-600 group-hover:text-white transition-colors">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h4 class="text-xl font-bold text-gray-900 mb-3">Retirement Planning</h4>
                    <p class="text-gray-600 leading-relaxed mb-4">Secure your future with long-term strategies that ensure financial freedom and a legacy of sustainability.</p>
                    <a href="#" class="text-greenstone-600 font-medium hover:text-greenstone-800 inline-flex items-center">Learn more <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></a>
                </div>

                <!-- Service 3 -->
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-xl hover:border-greenstone-200 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-greenstone-50 rounded-xl flex items-center justify-center text-greenstone-600 mb-6 group-hover:bg-greenstone-600 group-hover:text-white transition-colors">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                        </svg>
                    </div>
                    <h4 class="text-xl font-bold text-gray-900 mb-3">Green Business Loans</h4>
                    <p class="text-gray-600 leading-relaxed mb-4">Capital for eco-friendly businesses looking to expand, retrofit, or innovate in the green energy sector.</p>
                    <a href="#" class="text-greenstone-600 font-medium hover:text-greenstone-800 inline-flex items-center">Learn more <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></a>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Us / About Section -->
    <section id="about" class="py-24 bg-white/90 backdrop-blur-md relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid lg:grid-cols-2 gap-16 items-center">
                <div class="order-2 lg:order-1">
                    <div class="relative rounded-2xl overflow-hidden shadow-2xl">
                       <div class="absolute inset-0 bg-greenstone-900/10"></div>
                       <!-- Placeholder for team/office image -->
                       <div class="bg-gray-200 w-full h-[500px] flex items-center justify-center text-gray-400">
                            <svg class="w-24 h-24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                       </div>
                    </div>
                </div>
                <div class="order-1 lg:order-2">
                    <h2 class="text-greenstone-700 font-semibold tracking-wide uppercase text-sm mb-3">Who We Are</h2>
                    <h3 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Finance with a Conscience</h3>
                    <p class="text-gray-600 text-lg mb-6 leading-relaxed">
                        At Greenstone Finance, we believe that your money should work as hard for the planet as it does for you. Founded in 2015, we set out to prove that ethical investing isn't just a niche—it's the future.
                    </p>
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-start">
                            <div class="flex-shrink-0 w-6 h-6 rounded-full bg-greenstone-100 flex items-center justify-center mt-1 mr-3">
                                <svg class="w-4 h-4 text-greenstone-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <span class="text-gray-700">Transparency in every transaction and fee.</span>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 w-6 h-6 rounded-full bg-greenstone-100 flex items-center justify-center mt-1 mr-3">
                                <svg class="w-4 h-4 text-greenstone-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <span class="text-gray-700">Strict adherence to global sustainability standards.</span>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 w-6 h-6 rounded-full bg-greenstone-100 flex items-center justify-center mt-1 mr-3">
                                <svg class="w-4 h-4 text-greenstone-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <span class="text-gray-700">Personalized service from certified financial advisors.</span>
                        </li>
                    </ul>
                    <a href="#contact" class="px-6 py-3 bg-white border-2 border-greenstone-700 text-greenstone-700 font-bold rounded-lg hover:bg-greenstone-700 hover:text-white transition-all">
                        Read Our Story
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section id="testimonials" class="py-24 bg-greenstone-50/90 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl md:text-4xl font-bold text-center text-gray-900 mb-16">Trusted by Conscious Investors</h2>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Review 1 -->
                <div class="bg-white p-8 rounded-2xl shadow-sm">
                    <div class="flex items-center mb-4">
                        <div class="text-yellow-400 flex">
                            <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
                        </div>
                    </div>
                    <p class="text-gray-600 italic mb-6">"I was skeptical that 'green' investing could match the returns of my old portfolio. Greenstone proved me wrong. My portfolio is up 12% this year."</p>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center font-bold text-gray-500">SJ</div>
                        <div class="ml-3">
                            <p class="text-sm font-bold text-gray-900">Sarah Jenkins</p>
                            <p class="text-xs text-gray-500">Small Business Owner</p>
                        </div>
                    </div>
                </div>

                <!-- Review 2 -->
                <div class="bg-white p-8 rounded-2xl shadow-sm">
                    <div class="flex items-center mb-4">
                        <div class="text-yellow-400 flex">
                            <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
                        </div>
                    </div>
                    <p class="text-gray-600 italic mb-6">"The transparency is unmatched. I know exactly where my money is going and the impact it's having on the world. Highly recommended."</p>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center font-bold text-gray-500">MR</div>
                        <div class="ml-3">
                            <p class="text-sm font-bold text-gray-900">Michael Ross</p>
                            <p class="text-xs text-gray-500">Software Engineer</p>
                        </div>
                    </div>
                </div>

                <!-- Review 3 -->
                <div class="bg-white p-8 rounded-2xl shadow-sm">
                    <div class="flex items-center mb-4">
                        <div class="text-yellow-400 flex">
                            <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
                        </div>
                    </div>
                    <p class="text-gray-600 italic mb-6">"Finally, a financial partner that aligns with my family's values. The advisory team is knowledgeable, patient, and truly cares."</p>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center font-bold text-gray-500">EL</div>
                        <div class="ml-3">
                            <p class="text-sm font-bold text-gray-900">Emily Liu</p>
                            <p class="text-xs text-gray-500">Architect</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA / Contact Section -->
    <section id="contact" class="py-24 bg-white/90 backdrop-blur-md">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-greenstone-700 rounded-3xl overflow-hidden shadow-2xl flex flex-col md:flex-row">
                <div class="p-10 md:w-1/2 text-white flex flex-col justify-center">
                    <h3 class="text-3xl font-bold mb-4">Ready to Grow Your Wealth Sustainably?</h3>
                    <p class="text-greenstone-100 mb-8">Book a free 30-minute discovery call with one of our certified advisors. No commitment, just conversation.</p>
                    <div class="space-y-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-3 text-greenstone-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span>+1 (555) 123-4567</span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-3 text-greenstone-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>hello@greenstonefinance.com</span>
                        </div>
                    </div>
                </div>
                <div class="p-10 md:w-1/2 bg-white">
                    <form class="space-y-4" onsubmit="event.preventDefault(); alert('Thank you! We will contact you shortly.');">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                            <input type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-greenstone-500 focus:border-transparent outline-none transition-all" placeholder="John Doe">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                            <input type="email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-greenstone-500 focus:border-transparent outline-none transition-all" placeholder="john@example.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Interest</label>
                            <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-greenstone-500 focus:border-transparent outline-none transition-all bg-white">
                                <option>Wealth Management</option>
                                <option>Retirement Planning</option>
                                <option>Business Lending</option>
                                <option>Other</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full bg-greenstone-700 text-white font-bold py-3 rounded-lg hover:bg-greenstone-800 transition-colors shadow-lg">
                            Request Consultation
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white pt-16 pb-8 border-t border-gray-800 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
                <div class="col-span-1 md:col-span-1">
                    <div class="flex items-center gap-2 mb-4">
                        <img src="http://googleusercontent.com/image_generation_content/0" alt="Logo" class="h-8 w-auto brightness-200 grayscale contrast-200">
                        <span class="font-bold text-xl">Greenstone</span>
                    </div>
                    <p class="text-gray-400 text-sm leading-relaxed">
                        Empowering investors to build wealth while building a better world. Sustainable finance for a sustainable future.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-4 text-greenstone-400">Services</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition-colors">Wealth Management</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Sustainable Investing</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Retirement Planning</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Impact Lending</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-4 text-greenstone-400">Company</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition-colors">About Us</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Careers</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Press</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-4 text-greenstone-400">Legal</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition-colors">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Disclosures</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center text-sm text-gray-500">
                <p>&copy; 2024 Greenstone Finance. All rights reserved.</p>
                <div class="flex space-x-6 mt-4 md:mt-0">
                    <a href="#" class="hover:text-white transition-colors">Twitter</a>
                    <a href="#" class="hover:text-white transition-colors">LinkedIn</a>
                    <a href="#" class="hover:text-white transition-colors">Instagram</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Three.js Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('canvas-container');

            // 1. Scene
            const scene = new THREE.Scene();
            // Light greenish fog for depth
            scene.fog = new THREE.Fog(0xffffff, 5, 40); 
            scene.background = new THREE.Color(0xffffff);

            // 2. Camera
            const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
            camera.position.z = 10;
            camera.position.y = 0;

            // 3. Renderer
            const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
            renderer.setSize(window.innerWidth, window.innerHeight);
            renderer.setPixelRatio(window.devicePixelRatio);
            container.appendChild(renderer.domElement);

            // 4. Lighting
            const ambientLight = new THREE.AmbientLight(0xffffff, 0.7);
            scene.add(ambientLight);

            const directionalLight = new THREE.DirectionalLight(0x22c55e, 0.8);
            directionalLight.position.set(5, 10, 7);
            scene.add(directionalLight);
            
            const directionalLight2 = new THREE.DirectionalLight(0x166534, 0.5);
            directionalLight2.position.set(-5, -2, -5);
            scene.add(directionalLight2);

            // 5. Objects (Floating Stones)
            const stonesGroup = new THREE.Group();
            scene.add(stonesGroup);

            // Create low-poly stones using IcosahedronGeometry with detail 0
            const geometry = new THREE.IcosahedronGeometry(1, 0);
            
            // Generate multiple stones
            const colors = [0xdcfce7, 0x86efac, 0x4ade80, 0x22c55e, 0x16a34a]; // Green shades from config
            const stoneCount = 30;

            for(let i = 0; i < stoneCount; i++) {
                const color = colors[Math.floor(Math.random() * colors.length)];
                const material = new THREE.MeshPhongMaterial({
                    color: color,
                    flatShading: true, // Key for low-poly look
                    shininess: 10
                });
                
                const stone = new THREE.Mesh(geometry, material);

                // Random Position spread out
                stone.position.x = (Math.random() - 0.5) * 40;
                stone.position.y = (Math.random() - 0.5) * 40;
                stone.position.z = (Math.random() - 0.5) * 20 - 5; // Mostly behind

                // Random Scale
                const scale = Math.random() * 0.8 + 0.2;
                stone.scale.set(scale, scale, scale);

                // Random Rotation
                stone.rotation.x = Math.random() * Math.PI;
                stone.rotation.y = Math.random() * Math.PI;

                // Add custom rotation speed data to the object
                stone.userData = {
                    rotationSpeedX: (Math.random() - 0.5) * 0.01,
                    rotationSpeedY: (Math.random() - 0.5) * 0.01,
                    floatSpeed: Math.random() * 0.02,
                    initialY: stone.position.y
                };

                stonesGroup.add(stone);
            }

            // 6. Animation & Parallax Variables
            let scrollY = 0;
            let mouseX = 0;
            let mouseY = 0;
            let targetScrollY = 0;

            // Handle Scroll
            window.addEventListener('scroll', () => {
                targetScrollY = window.scrollY;
            });

            // Handle Mouse Move
            window.addEventListener('mousemove', (event) => {
                mouseX = (event.clientX / window.innerWidth) * 2 - 1;
                mouseY = -(event.clientY / window.innerHeight) * 2 + 1;
            });

            // Handle Resize
            window.addEventListener('resize', () => {
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                renderer.setSize(window.innerWidth, window.innerHeight);
            });

            const clock = new THREE.Clock();

            // Animation Loop
            function animate() {
                requestAnimationFrame(animate);
                
                const time = clock.getElapsedTime();

                // Smooth Scroll Damping
                scrollY += (targetScrollY - scrollY) * 0.05;

                // Parallax Effects
                // 1. Rotate the whole group based on scroll
                stonesGroup.rotation.y = scrollY * 0.0002;
                
                // 2. Move camera vertically slightly opposite to scroll (parallax)
                camera.position.y = -scrollY * 0.01;

                // 3. Mouse Parallax (subtle)
                camera.position.x += (mouseX * 0.5 - camera.position.x) * 0.05;
                camera.position.y += (mouseY * 0.5 - camera.position.y - (scrollY * 0.01)) * 0.05;
                
                // 4. Look at center
                camera.lookAt(0, camera.position.y, 0);

                // Animate individual stones
                stonesGroup.children.forEach(stone => {
                    stone.rotation.x += stone.userData.rotationSpeedX;
                    stone.rotation.y += stone.userData.rotationSpeedY;
                    // Gentle floating bob
                    stone.position.y = stone.userData.initialY + Math.sin(time + stone.position.x) * 0.5;
                });

                renderer.render(scene, camera);
            }

            animate();
        });

        // Mobile Menu Script (Original)
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        const navbar = document.getElementById('navbar');

        if(btn) {
            btn.addEventListener('click', () => {
                menu.classList.toggle('hidden');
            });
        }

        // Close mobile menu when clicking a link
        if(menu) {
            menu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    menu.classList.add('hidden');
                });
            });
        }

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            if (window.scrollY > 10) {
                navbar.classList.add('shadow-md');
            } else {
                navbar.classList.remove('shadow-md');
            }
        });
    </script>
</body>
</html>