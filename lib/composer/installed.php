<?php return array(
    'root' => array(
        'name' => 'myclub/myclub-booking',
        'pretty_version' => 'dev-main',
        'version' => 'dev-main',
        'reference' => 'f44477cc4302da98c894556ec3d954e804ffc208',
        'type' => 'wordpress-plugin',
        'install_path' => __DIR__ . '/../../',
        'aliases' => array(),
        'dev' => true,
    ),
    'versions' => array(
        'myclub/common-lib' => array(
            'pretty_version' => '1.0.4',
            'version' => '1.0.4.0',
            'reference' => 'a7bb7478673b25c2888765bd0fd40815c2e08bc1',
            'type' => 'library',
            'install_path' => __DIR__ . '/../myclub/common-lib',
            'aliases' => array(),
            'dev_requirement' => false,
        ),
        'myclub/myclub-booking' => array(
            'pretty_version' => 'dev-main',
            'version' => 'dev-main',
            'reference' => 'f44477cc4302da98c894556ec3d954e804ffc208',
            'type' => 'wordpress-plugin',
            'install_path' => __DIR__ . '/../../',
            'aliases' => array(),
            'dev_requirement' => false,
        ),
    ),
);
