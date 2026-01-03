<?php
/**
 * Router Class
 * Handle URL routing
 */

class Router {
    private $controller = 'AuthController';
    private $method = 'login';
    private $params = [];
    
    public function __construct() {
        $url = $this->parseUrl();
        
        // Check for controller
        if (isset($url[0]) && !empty($url[0])) {
            $controllerName = ucfirst($url[0]) . 'Controller';
            $controllerFile = APP_PATH . '/controllers/' . $controllerName . '.php';
            
            if (file_exists($controllerFile)) {
                $this->controller = $controllerName;
                // Set default method to 'index' for non-Auth controllers
                if ($controllerName !== 'AuthController') {
                    $this->method = 'index';
                }
                unset($url[0]);
            }
        }
        
        // Require controller file
        $controllerFile = APP_PATH . '/controllers/' . $this->controller . '.php';
        
        if (!file_exists($controllerFile)) {
            $this->show404();
            return;
        }
        
        require_once $controllerFile;
        $this->controller = new $this->controller;
        
        // Check for method
        if (isset($url[1]) && !empty($url[1])) {
            if (method_exists($this->controller, $url[1])) {
                $this->method = $url[1];
                unset($url[1]);
            }
        }
        
        // Get params
        $this->params = $url ? array_values($url) : [];
        
        // Call method with params
        call_user_func_array([$this->controller, $this->method], $this->params);
    }
    
    /**
     * Parse URL
     * @return array
     */
    private function parseUrl() {
        if (isset($_GET['url'])) {
            $url = rtrim($_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            $url = explode('/', $url);
            return $url;
        }
        
        return [];
    }
    
    /**
     * Show 404 error page
     */
    private function show404() {
        http_response_code(404);
        echo '<h1>404 - Page Not Found</h1>';
        echo '<p>The page you are looking for does not exist.</p>';
        echo '<a href="' . base_url() . '">Go to Home</a>';
        exit;
    }
}