<?php

use PHPUnit\Framework\TestCase;

class ControllersSimpleTest extends TestCase
{
    private $controllerClasses = [
        'App\Controllers\HomeController',
        'App\Controllers\AuthController',
        'App\Controllers\AccountController',
        'App\Controllers\DoctorsController',
        'App\Controllers\ChatController',
        'App\Controllers\DoctorAuthController',
        'App\Controllers\ApiChatController'
    ];
    
    public function testAllControllersExist()
    {
        foreach ($this->controllerClasses as $class) {
            $this->assertTrue(class_exists($class), "Class $class does not exist");
        }
    }
    
    public function testAuthControllerHasLoginMethods()
    {
        $this->assertTrue(method_exists('App\Controllers\AuthController', 'loginForm'));
        $this->assertTrue(method_exists('App\Controllers\AuthController', 'login'));
        $this->assertTrue(method_exists('App\Controllers\AuthController', 'registerForm'));
        $this->assertTrue(method_exists('App\Controllers\AuthController', 'register'));
        $this->assertTrue(method_exists('App\Controllers\AuthController', 'logout'));
    }
    
    public function testAccountControllerHasMethods()
    {
        $this->assertTrue(method_exists('App\Controllers\AccountController', 'index'));
        $this->assertTrue(method_exists('App\Controllers\AccountController', 'cancel'));
        $this->assertTrue(method_exists('App\Controllers\AccountController', 'delete'));
    }
    
    public function testDoctorsControllerHasMethods()
    {
        $this->assertTrue(method_exists('App\Controllers\DoctorsController', 'index'));
        $this->assertTrue(method_exists('App\Controllers\DoctorsController', 'show'));
        $this->assertTrue(method_exists('App\Controllers\DoctorsController', 'book'));
    }
    
    public function testHomeControllerHasIndexMethod()
    {
        $this->assertTrue(method_exists('App\Controllers\HomeController', 'index'));
    }
    
    public function testChatControllerHasChatMethods()
    {
        $this->assertTrue(method_exists('App\Controllers\ChatController', 'chatWithDoctor'));
    }
    
    public function testApiChatControllerHasApiMethods()
    {
        $this->assertTrue(method_exists('App\Controllers\ApiChatController', 'sendMessage'));
        $this->assertTrue(method_exists('App\Controllers\ApiChatController', 'getMessages'));
    }
}