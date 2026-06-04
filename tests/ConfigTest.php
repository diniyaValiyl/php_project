<?php

use PHPUnit\Framework\TestCase;
use App\Core\Config;

class ConfigTest extends TestCase
{
    public function testConfigIsSingleton()
    {
        $config1 = Config::getInstance();
        $config2 = Config::getInstance();
        
        $this->assertSame($config1, $config2);
    }
    
    public function testConfigHasLogger()
    {
        $config = Config::getInstance();
        $logger = $config->getLogger();
        
        $this->assertInstanceOf(Monolog\Logger::class, $logger);
    }
    
    public function testConfigHasGetMethod()
    {
        $config = Config::getInstance();
        
        $this->assertTrue(method_exists($config, 'get'));
        $this->assertTrue(method_exists($config, 'logError'));
    }
    
    public function testConfigGetReturnsDefaultForMissingKey()
    {
        $config = Config::getInstance();
        
        $this->assertEquals('default', $config->get('NONEXISTENT_KEY', 'default'));
        $this->assertNull($config->get('NONEXISTENT_KEY'));
    }
}