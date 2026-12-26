    <footer class="footer bg-light">
        <div class="container">
            <div class="row accordion" id="footer-accordion">
                <div class="col-md-4 col-xl-3 mb-2 footer-accordion-item accordion-item">
                    <button class="accordion-button footer-accordion-button collapsed px-0" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                        <h5>Get in touch</h5>
                    </button>
                    <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                        <a href="#!">
                            <img src="{{ asset('kalles/images/svg/kalles.svg') }}" alt="" height="29">
                        </a>
    
                        <div class="mt-4 pt-2">
                            <p class="d-flex align-items-start text-muted gap-2">
                                <i class="pegk pe-7s-map-marker fs-24"></i>
                                <span>184 Main Rd E, St Albans <br> <span class="pl__30">VIC 3021, Australia</span></span>
                            </p>
                            <p class="d-flex align-items-start text-muted gap-2">
                                <i class="pegk pe-7s-mail fs-24"></i>
                                <a href="mailto:contact@company.com" class="text-reset">contact@company.com</a>
                            </p>
                            <p class="d-flex align-items-start text-muted gap-2">
                                <i class="pegk pe-7s-call fs-24"></i>
                                <span>+001 2233 456 </span>
                            </p>
                            <div class="footer-social d-flex align-items-center gap-4 mt-4">
                                <a href="https://www.facebook.com" class="d-inline-block">
                                    <i class="facl facl-facebook"></i>
                                </a>
                                <a href="https://twitter.com" class="d-inline-block">
                                    <i class="facl facl-twitter"></i>
                                </a>
                                <a href="https://www.instagram.com" class="d-inline-block">
                                    <i class="facl facl-instagram"></i>
                                </a>
                                <a href="https://www.linkedin.com" class="d-inline-block">
                                    <i class="facl facl-linkedin"></i>
                                </a>
                                <a href="https://www.pinterest.com" class="d-inline-block">
                                    <i class="facl facl-pinterest"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 col-xl-2 mb-2 accordion-item footer-accordion-item">
                    <button class="accordion-button footer-accordion-button px-0 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                        <h5>Categories</h5>
                    </button>
                    <h5 class="fw-medium d-none d-md-block">Categories</h5>
                    <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                        <div class="mt-md-4 pt-md-2">
                            <ul class="menu list-unstyled">
                                <li class="menu-item">
                                    <a href="shop-filter-sidebar.html" class="text-muted">Men</a>
                                </li>
                                <li class="menu-item">
                                    <a href="shop-filter-sidebar.html" class="text-muted">Women</a>
                                </li>
                                <li class="menu-item">
                                    <a href="shop-1600px-layout.html" class="text-muted">Accessories</a>
                                </li>
                                <li class="menu-item">
                                    <a href="shop-1600px-layout.html" class="text-muted">Shoes</a>
                                </li>
                                <li class="menu-item">
                                    <a href="shop-1600px-layout.html" class="text-muted">Denim</a>
                                </li>
                                <li class="menu-item">
                                    <a href="shop-1600px-layout.html" class="text-muted">Dress</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div><!--end col-->
                <div class="col-md-3 col-xl-2 mb-2 accordion-item footer-accordion-item">
                    <button class="accordion-button footer-accordion-button px-0 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                        <h5>Infomation</h5>
                    </button>
                    <h5 class="fw-medium d-none d-md-block">Infomation</h5>
                    <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                        <div class="mt-md-4 pt-md-2">
                            <ul class="menu list-unstyled">
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">About Us</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Contact Us</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Terms &amp; Conditions</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Returns &amp; Exchanges</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Shipping &amp; Delivery</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Privacy Policy</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div><!--end col-->
                <div class="col-md-3 col-xl-2 mb-2 accordion-item footer-accordion-item">
                    <button class="accordion-button footer-accordion-button px-0 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                        <h5>Useful links</h5>
                    </button>
                    <h5 class="fw-medium d-none d-md-block">Useful links</h5>
                    <div id="collapseFour" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                        <div class="mt-md-4 pt-md-2">
                            <ul class="menu list-unstyled">
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Store Location</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Latest News</a>
                                </li>
                                <li class="menu-item">
                                    @auth
                                        <a href="{{ route('account.show') }}" class="text-muted">{{ __('storefront.nav.account') }}</a>
                                    @else
                                        <a href="#accountOffcanvas" class="text-muted" data-bs-toggle="offcanvas" aria-controls="accountOffcanvas">{{ __('storefront.nav.account') }}</a>
                                    @endauth
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">Size Guide</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">FAQs 2</a>
                                </li>
                                <li class="menu-item">
                                    <a href="#!" class="text-muted">FAQs</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div><!--end col-->
                <div class="col-md-10 col-xl-3 col-lg-5 mb-2 accordion-item footer-accordion-item">
                    <button class="accordion-button footer-accordion-button px-0 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                        <h5>Newsletter Signup</h5>
                    </button>
                    <h5 class="fw-medium d-none d-md-block">Newsletter Signup</h5>
                    <div id="collapseFive" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                        <div class="mt-md-4 pt-md-2">
                            <p class="text-muted">Subscribe to our newsletter and get 10% off your first purchase</p>
                            <form id="contact_form" class="d-block">
                                <div class="footer-subscribe position-relative">
                                    <input type="email" name="email" placeholder="Your email address" value="" class="border-dark input-text form-control w-100 rounded-pill" required="required">
                                    <button type="submit" class="btn btn-dark position-absolute rounded-pill">
                                        <span>Subscribe</span>
                                    </button>
                                </div>
                            </form>
                            <div class="mt-3">
                                <img src="{{ asset('kalles/images/payment2.png') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div><!--end col-->
            </div><!--end row-->
        </div><!--end container-->
    </footer>
    
    <div class="footer-alt mb-5 mb-lg-0 py-4">
        <div class="container">
            <div class="row justify-between text-center text-lg-start">
                <div class="col-lg-6 text-muted">
                    Copyright ©
                    <script>document.write(new Date().getFullYear())</script> <a href="#!" class="link-info">Kalles</a> all
                    rights reserved. Powered by <span class="text-dark">SRBThemes</span>
                </div>
                <div class="col-lg-6">
                    <ul id="footer-menu" class="mt-2 mt-lg-0 list-unstyled d-flex align-items-center mb-0 justify-content-lg-end justify-content-center flex-wrap">
                        <li class="menu-item ">
                            <a href="shop-filter-sidebar.html" class="text-muted mx-2">Shop</a>
                        </li>
                        <li class="menu-item ">
                            <a href="about-us.html" class="text-muted mx-2">About Us</a>
                        </li>
                        <li class="menu-item ">
                            <a href="contact.html" class="text-muted mx-2">Contact</a>
                        </li>
                        <li class="menu-item ">
                            <a href="blog-grid.html" class="text-muted mx-2">Blog</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="responsive-footer d-lg-none position-fixed bottom-0 start-0 end-0 d-flex align-items-center justify-content-around gap-3 py-2 z-2">
        <a href="shop-filter-sidebar.html">
            <div class="toolbar_icon text-center"></div>
            <h6 class="fw-medium fs-12 pt-2 mb-0">Shop</h6>
        </a>
        <a href="wishlist.html">
            <div class="toolbar_icon text-center icon3 position-relative">
                <span class="position-absolute top-0 tag">3</span>
            </div>
            <h6 class="fw-medium fs-12 pt-2 mb-0">Wishlist</h6>
        </a>
        <a data-bs-toggle="offcanvas" href="#shoppingCartOffcanvas" aria-controls="shoppingCartOffcanvas">
            <div class="toolbar_icon text-center icon4 position-relative">
                <span class="position-absolute top-0 tag">{{ $cart->count() }}</span>
            </div>
            <h6 class="fw-medium fs-12 pt-2 ms-2 mb-0">{{ __('storefront.cart.title') }}</h6>
        </a>
        @auth
            <a href="{{ route('account.show') }}">
                <div class="toolbar_icon text-center icon5"></div>
                <h6 class="fw-medium fs-12 pt-2 mb-0">{{ __('storefront.nav.account') }}</h6>
            </a>
        @else
            <a data-bs-toggle="offcanvas" href="#accountOffcanvas" aria-controls="accountOffcanvas">
                <div class="toolbar_icon text-center icon5"></div>
                <h6 class="fw-medium fs-12 pt-2 mb-0">{{ __('storefront.nav.account') }}</h6>
            </a>
        @endauth
        <a data-bs-toggle="offcanvas" href="#searchOffcanvas" aria-controls="searchOffcanvas">
            <div class="toolbar_icon text-center icon6"></div>
            <h6 class="fw-medium fs-12 pt-2 mb-0">Search</h6>
        </a>
    </div>
    
    <a href="#" x-on:click.prevent="
          window.scrollTo({
             top: 0,
             behavior: 'smooth'
          });
       " class="position-fixed bg-white border rounded d-flex align-items-center justify-content-center shadow" id="nt_backtop">
        <i class="pr pegk pe-7s-angle-up"></i>
    </a>
    
    <!-- Laravel locale owns RTL/LTR; demo toggle removed -->
    

