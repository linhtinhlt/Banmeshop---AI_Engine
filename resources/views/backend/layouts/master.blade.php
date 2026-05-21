<!DOCTYPE html>
<!--
Template Name: Enigma - HTML Admin Dashboard Template
Author: Left4code
Website: http://www.left4code.com/
Contact: muhammadrizki@left4code.com
Purchase: https://themeforest.net/user/left4code/portfolio
Renew Support: https://themeforest.net/user/left4code/portfolio
License: You must have a valid license purchased only from themeforest(the above link) in order to legally use the theme for your project.
-->
<?php
$detail = \App\Models\SettingDetail::find(1);
?> 
<html lang="en" class="light">
    <!-- BEGIN: Head -->
    <head>
        @include('backend.layouts.head')
         <script src="https://cdn.tailwindcss.com"></script>
        
    </head>
    <!-- END: Head -->
    <body class="py-5 md:py-0 no-reset">
        <!-- BEGIN: Mobile Menu -->
        @include('backend.layouts.mobilemenu')
        <!-- END: Mobile Menu -->
        <!-- BEGIN: Top Bar -->
        @include('backend.layouts.topbar')
        <!-- END: Top Bar -->
      
        <div class="flex overflow-hidden">
            
            <!-- BEGIN: Side Menu -->
            @include('backend.layouts.sidebar')
            <!-- END: Side Menu -->
          
            <!-- BEGIN: Content -->
            <div id="fm" style="height: 600px;"></div>
            @yield('content')
            <!-- END: Content -->
        </div>
        
        @include('backend.layouts.footer')

        @yield('scripts')

        {{-- Chart.js --}}
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    </body>
</html>


