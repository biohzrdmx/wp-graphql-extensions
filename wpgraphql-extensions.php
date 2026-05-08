<?php

declare(strict_types = 1);

/**
 * Plugin Name:                 WPGraphQL Extensions
 * Plugin URI:                  https://github.com/biohzrdmx/wp-graphql-extensions
 * Description:                 Disable DEBUG_LOGS_INACTIVE message and add validateUserCredentials mutation
 * Version:                     1.0.0
 * Requires                     PHP: 8.3
 * Author:                      biohzrdmx
 * Author                       URI: https://github.com/biohzrdmx
 * License:                     MIT
 * License URI:                 https://mit-license.org/
 * Requires Plugins:            wp-graphql
 * WPGraphQL requires at least: 2.12.0
 * WPGraphQL tested up to:      2.12.0
 */

if( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

add_filter( 'graphql_request_results', function( $response ) {
    if ( $response instanceof \GraphQL\Executor\ExecutionResult ) {
        $response = $response->toArray();
    }
    if ( is_array( $response ) && isset( $response['extensions'] ) ) {
        unset( $response['extensions'] );
    }
    return $response;
}, 10, 1 );

add_action( 'graphql_register_types', function() {
    register_graphql_mutation( 'validateUserCredentials', [
        'inputFields' => [
            'username' => [
                'type' => [ 'non_null' => 'String' ],
            ],
            'password' => [
                'type' => [ 'non_null' => 'String' ],
            ],
        ],
        'outputFields' => [
            'isValid' => [
                'type' => 'Boolean',
                'resolve' => fn( $payload ) => $payload['isValid'],
            ],
            'userId' => [
                'type' => 'Int',
                'resolve' => fn( $payload ) => $payload['userId'],
            ],
        ],
        'mutateAndGetPayload' => function( $input ) {
            if (! current_user_can('list_users') ) {
                throw new GraphQL\Error\UserError( __( 'Not enough permissions to execute this validation.' ) );
            }
            $user = wp_authenticate( $input['username'], $input['password'] );
            if ( is_wp_error( $user ) ) {
                return [
                    'isValid' => false,
                    'userId'  => null,
                ];
            }
            return [
                'isValid' => true,
                'userId'  => $user->ID,
            ];
        },
    ]);
});
