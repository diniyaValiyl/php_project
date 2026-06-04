<?php

use PHPUnit\Framework\TestCase;
use App\Core\Database;

class DatabaseTest extends TestCase
{
    private static $originalConnection;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Сохраняем оригинальное соединение
        $reflection = new ReflectionClass(Database::class);
        $prop = $reflection->getProperty('connection');
        $prop->setAccessible(true);
        self::$originalConnection = $prop->getValue();
        $prop->setValue(null, null);
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        
        // Восстанавливаем
        $reflection = new ReflectionClass(Database::class);
        $prop = $reflection->getProperty('connection');
        $prop->setAccessible(true);
        $prop->setValue(null, self::$originalConnection);
    }
    
    public function testGetConnectionReturnsPdoInstance()
    {
        // Подменяем путь к БД на in-memory через рефлексию
        $config = App\Core\Config::getInstance();
        $reflection = new ReflectionClass($config);
        $prop = $reflection->getProperty('config');
        $prop->setAccessible(true);
        $oldConfig = $prop->getValue($config);
        $newConfig = $oldConfig;
        $newConfig['DB_PATH'] = ':memory:';
        $prop->setValue($config, $newConfig);
        
        $connection = Database::getConnection();
        
        $this->assertInstanceOf(PDO::class, $connection);
    }
    
    public function testConnectionHasSqliteDriver()
    {
        $connection = Database::getConnection();
        $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);
        
        $this->assertEquals('sqlite', $driver);
    }
    
    public function testConnectionIsSingleton()
    {
        $connection1 = Database::getConnection();
        $connection2 = Database::getConnection();
        
        $this->assertSame($connection1, $connection2);
    }
}