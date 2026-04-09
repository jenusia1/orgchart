<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="app-navigation-dark app-header-dark app-font-family-nunito">

<head>
    <meta charset="utf-8"/>
    <meta http-equiv="x-ua-compatible" content="IE=edge"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content=""/>
    <meta name="keyword" content=""/>
    <meta name="author" content="flexilecode"/>
    <!--! The above 6 meta tags *must* come first in the head; any other head content must come *after* these tags !-->
    <!--! BEGIN: Apps Title-->
    <title>{{ config('app.name') }} | @yield('page.title')</title>
    <!--! END:  Apps Title-->
    <!--! BEGIN: Favicon-->
    <link rel="shortcut icon" type="image/x-icon" href="/images/favicon.ico"/>
    <!--! END: Favicon-->
    <!--! BEGIN: Vendors CSS-->
    <link rel="stylesheet" type="text/css" href="/vendors/css/vendors.min.css"/>
    <link rel="stylesheet" type="text/css" href="/vendors/css/daterangepicker.min.css"/>
    <!--! END: Vendors CSS-->
    <!--! BEGIN: Custom CSS-->
    @vite([
        'resources/scss/bootstrap/bootstrap.scss',
        'resources/scss/theme.scss',
        'resources/css/custom/main.css',
    ])
    <!--! END: Custom CSS-->
    <!--! HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries !-->
    <!--! WARNING: Respond.js doesn"t work if you view the page via file: !-->
    <!--[if lt IE 9]>
    <script src="https:oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script src="https:oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
    @stack('styles')
</head>
<body>
    @include('includes.navigation')
    @include('includes.header')
    <main class="nxl-container d-flex flex-column justify-content-between">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title">
                        <h5 class="m-b-10">@yield('page.title')</h5>
                    </div>
                    {{ Breadcrumbs::render() }}
                </div>
                @isset($pageActions)
                <div class="page-header-right ms-auto">
                    <div class="page-header-right-items">
                        {{ $pageActions }}
                    </div>
                    <div class="d-md-none d-flex align-items-center">
                        <a href="javascript:void(0)" class="page-header-right-open-toggle">
                            <i class="feather-align-right fs-20"></i>
                        </a>
                    </div>
                </div>
                @endisset
            </div>
            <div class="main-content">
                {{ $slot }}
            </div>
        </div>
        @include('includes.footer')
    </main>
    @include('includes.customizer')
    <!--! ================================================================ !-->
    <!--! Footer Script !-->
    <!--! ================================================================ !-->
    <!--! BEGIN: Vendors JS !-->
    @vite([
        'resources/js/app.js',
    ])
    <script src="/vendors/js/vendors.min.js"></script>
    <!-- vendors.min.js {always must need to be top} -->
    <script src="/vendors/js/daterangepicker.min.js"></script>
    <script src="/vendors/js/apexcharts.min.js"></script>
    <script src="/vendors/js/circle-progress.min.js"></script>
    <!--! END: Vendors JS !-->
    <!--! BEGIN: Apps Init  !-->
    <script src="/js/theme/common-init.min.js"></script>
    <script src="/js/theme/dashboard-init.min.js"></script>
    <!--! END: Apps Init !-->
    <!--! BEGIN: Theme Customizer  !-->
    <script src="/js/theme/theme-customizer-init.min.js"></script>
    <!--! END: Theme Customizer !-->
    @stack('js')
</body>
