<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Welcome\WelcomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin\PostsController;
use App\Http\Controllers\Admin\MenusController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\InquiriesController;
use App\Http\Controllers\Welcome\InquiryController;
use App\Http\Controllers\Admin\AdminController;
use App\Support\Package;


Route::get('/',[WelcomeController::class,'index'])->name('index');
Route::get('/image-view',[WelcomeController::class,'imageView'])->name('imageView');
Route::get('/image/{template?}/{image?}',[WelcomeController::class,'imageView2'])->name('imageView2');
Route::get('/sitemap.xml',[WelcomeController::class,'siteMapXml'])->name('siteMapXml');
Route::get('/search',[WelcomeController::class,'search'])->name('search');
Route::post('/contact-mail',[WelcomeController::class,'contactMail'])->name('contactMail');
Route::post('/inquiry',[InquiryController::class,'store'])->middleware('throttle:6,1')->name('inquirySubmit');
Route::post('/subscribe',[WelcomeController::class,'subscribe'])->name('subscribe');
Route::get('/switch/{lang?}',[WelcomeController::class,'language'])->name('language');
Route::get('/geo/filter/{id}',[WelcomeController::class,'geo_filter'])->name('geo_filter');

Route::get('/blog/category/{slug}',[WelcomeController::class,'blogCategory'])->name('blogCategory');
Route::get('/blog/author/{id}/{slug}',[WelcomeController::class,'blogAuthor'])->name('blogAuthor');
Route::get('/blog/tag/{slug}',[WelcomeController::class,'blogTag'])->name('blogTag');
Route::get('/blog/archives/{slug}',[WelcomeController::class,'blogArchives'])->name('blogArchives');
Route::get('/blog/search',[WelcomeController::class,'blogSearch'])->name('blogSearch');
Route::get('/blog/{slug}',[WelcomeController::class,'blogView'])->name('blogView');
Route::post('/blog-comments/{slug}',[WelcomeController::class,'blogComments'])->name('blogComments');

//Auth Route Start
Route::group(['middleware'=>['authCheck']], function(){
    Route::match(['get','post'],'/login',[AuthController::class,'login'])->name('login');
    Route::match(['get','post'],'/register',[AuthController::class,'register'])->name('register');
    Route::match(['get','post'],'/verify-otp',[AuthController::class,'verifyOtp'])->name('verifyOtp');
    Route::post('/resend-otp',[AuthController::class,'resendOtp'])->name('resendOtp');
    Route::match(['get','post'],'/forgot-password',[AuthController::class,'forgotPassword'])->name('forgotPassword');
    Route::match(['get','post'],'/reset-password',[AuthController::class,'resetPassword'])->name('resetPassword');
    Route::get('/auth/{provider}',[AuthController::class,'socialRedirect'])->name('socialRedirect');
    Route::get('/auth/{provider}/callback',[AuthController::class,'socialCallback'])->name('socialCallback');
});

Route::group(['middleware'=>['auth']], function(){
    Route::match(['get','post'],'/confirm-password',[AuthController::class,'confirmPassword'])->name('password.confirm');
    Route::post('/log-out',[AuthController::class,'logout'])->name('logout');
});

//User Panel (/user/*): logic here, views from the theme (theme::user.*). Only when package.php 'user_panel' => true
Route::group(['prefix'=>'user', 'as'=>'user.','middleware'=>['auth']], function(){
    Route::get('/dashboard',[UserController::class,'dashboard'])->name('dashboard');
    Route::match(['get','post'],'/profile',[UserController::class,'profile'])->name('profile');
    Route::match(['get','post'],'/change-password',[UserController::class,'changePassword'])->name('changePassword');
    Route::get('/requests/{type?}',[UserController::class,'requests'])->name('requests');
});

// Theme package routes (content types, terms, packages/<name>/routes.php) then the page catch-all
Package::routes();

Route::get('/{slug}',[WelcomeController::class,'pageView'])->name('pageView');


// Admin Route Group Start

// Permission: config/permissions.php ("permission:module" = action from {action}, "permission:module,list" = fixed)
Route::group(['prefix'=>'admin', 'as'=>'admin.','middleware'=>['auth','role:admin']], function(){

Route::get('/dashboard',[AdminController::class,'dashboard'])->name('dashboard');
Route::any('/my-profile',[AdminController::class,'myProfile'])->name('myProfile');
Route::get('/notifications/{type}',[AdminController::class,'notificationsOpen'])->name('notificationsOpen');


// Medies Library Route
Route::get('/medies',[AdminController::class,'medies'])->name('medies')->middleware('permission:medies,list');
Route::post('/medies/create',[AdminController::class,'mediesCreate'])->name('mediesCreate')->middleware('permission:medies,add');
Route::match(['get','post'],'/medies/edit/{id}',[AdminController::class,'mediesEdit'])->name('mediesEdit')->middleware('permission:medies,add');
Route::get('/medies/delete/{id}',[AdminController::class,'mediesDelete'])->name('mediesDelete'); // permission in controller (Media::canBeDeletedBy)
// Medies Library Route End


//Page Management
Route::get('/pages',[AdminController::class,'pages'])->name('pages')->middleware('permission:pages,list');
Route::any('/pages/{action}/{id?}',[AdminController::class,'pagesAction'])->name('pagesAction')->middleware('permission:pages');
//Page Management End

// Posts Comments Route
Route::middleware('permission:postsOther,comments')->group(function(){
Route::get('/posts/comments/all',[PostsController::class,'postsCommentsAll'])->name('postsCommentsAll');
Route::get('/posts/comments/post/{id}',[PostsController::class,'postsComments'])->name('postsComments');
Route::any('/posts/comments/{action}/{id}',[PostsController::class,'postsCommentsAction'])->name('postsCommentsAction');
});
// Posts Comments Route End

// Posts Categories Route
Route::middleware('permission:postsOther,category')->group(function(){
Route::get('/posts/categories',[PostsController::class,'postsCategories'])->name('postsCategories');
Route::any('/posts/categories/{action}/{id?}',[PostsController::class,'postsCategoriesAction'])->name('postsCategoriesAction');
});
// Posts Categories Route End

// Posts Tags Route
Route::middleware('permission:postsOther,tags')->group(function(){
Route::get('/posts/tags',[PostsController::class,'postsTags'])->name('postsTags');
Route::any('/posts/tags/{action}/{id?}',[PostsController::class,'postsTagsAction'])->name('postsTagsAction');
});
// Posts Tags Route End

// Posts Route
Route::get('/posts',[PostsController::class,'posts'])->name('posts')->middleware('permission:posts,list');
Route::any('/posts/{action}/{id?}',[PostsController::class,'postsAction'])->name('postsAction')->middleware('permission:posts');
// Posts Route End



// Theme package content (packages/<name>/package.php types + terms)
Route::get('/content/{type}',[ContentController::class,'content'])->name('content')->middleware('permission:@type,list');
Route::any('/content/{type}/{action}/{id?}',[ContentController::class,'contentAction'])->name('contentAction')->middleware('permission:@type');
Route::get('/terms/{type}',[ContentController::class,'terms'])->name('terms')->middleware('permission:@type,list');
Route::any('/terms/{type}/{action}/{id?}',[ContentController::class,'termsAction'])->name('termsAction')->middleware('permission:@type');
// Theme package content End

// Clients Route
Route::get('/clients',[AdminController::class,'clients'])->name('clients')->middleware('permission:clients,list');
Route::any('/clients/{action}/{id?}',[AdminController::class,'clientsAction'])->name('clientsAction')->middleware('permission:clients');
// Clients Route End

// Brands Route
Route::get('/brands',[AdminController::class,'brands'])->name('brands')->middleware('permission:brands,list');
Route::any('/brands/{action}/{id?}',[AdminController::class,'brandsAction'])->name('brandsAction')->middleware('permission:brands');
// Brands Route End

// Slider Route
Route::get('/sliders',[AdminController::class,'sliders'])->name('sliders')->middleware('permission:sliders,list');
Route::any('/sliders/{action}/{id?}',[AdminController::class,'slidersAction'])->name('slidersAction')->middleware('permission:sliders');
Route::any('/sliders/slide/{action}/{id}',[AdminController::class,'slideAction'])->name('slideAction')->middleware('permission:sliders');
// Slider Route End

// Gallery Route
Route::get('/galleries',[AdminController::class,'galleries'])->name('galleries')->middleware('permission:galleries,list');
Route::any('/galleries/{action}/{id?}',[AdminController::class,'galleriesAction'])->name('galleriesAction')->middleware('permission:galleries');
// Gallery Route End



// Menus Route
Route::get('/menus',[MenusController::class,'menus'])->name('menus')->middleware('permission:menus,list');
Route::any('/menus/config/{action}/{id?}',[MenusController::class,'menusAction'])->name('menusAction')->middleware('permission:menus');
Route::post('/menus/items/post/{id}',[MenusController::class,'menusItemsPost'])->name('menusItemsPost')->middleware('permission:menus,add');
Route::any('/menus/items/{action}/{id}',[MenusController::class,'menusItemsAction'])->name('menusItemsAction')->middleware('permission:menus');
// Menus Route End

//User Management
Route::get('/users/admin/',[AdminController::class,'usersAdmin'])->name('usersAdmin')->middleware('permission:adminUsers,list');
Route::any('/users/admin/{action}/{id?}',[AdminController::class,'usersAdminAction'])->name('usersAdminAction')->middleware('permission:adminUsers');

Route::get('/users/customer/',[AdminController::class,'usersCustomer'])->name('usersCustomer')->middleware('permission:users,list');
Route::any('/users/customer/{action}/{id?}',[AdminController::class,'usersCustomerAction'])->name('usersCustomerAction')->middleware('permission:users');

Route::get('/users/roles',[AdminController::class,'userRoles'])->name('userRoles')->middleware('permission:adminRoles,list');
Route::any('/users/roles/{action}/{id?}',[AdminController::class,'userRoleAction'])->name('userRoleAction')->middleware('permission:adminRoles');

Route::get('/subscribes',[AdminController::class,'subscribes'])->name('subscribes')->middleware('permission:subscribe,list');

// Inquiries (website forms: contact, booking, quote)
Route::get('/inquiries',[InquiriesController::class,'inquiries'])->name('inquiries')->middleware('permission:inquiries,list');
Route::any('/inquiries/{action}/{id}',[InquiriesController::class,'inquiriesAction'])->name('inquiriesAction')->middleware('permission:inquiries');



// Apps Setting
Route::get('/setting/{type}',[AdminController::class,'setting'])->name('setting')->middleware('permission:appsSetting,@type');
Route::post('/setting/{type}/update',[AdminController::class,'settingUpdate'])->name('settingUpdate')->middleware('permission:appsSetting,@type');

});
