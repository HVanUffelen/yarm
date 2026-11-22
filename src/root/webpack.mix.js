const mix = require('laravel-mix');
const fs = require('fs');
const path = require('path');

const sourceRoot = path.resolve(__dirname, '..');
const dependencyRoot = path.resolve(__dirname, 'node_modules');

mix.setPublicPath('../public');

/*
|--------------------------------------------------------------------------
| Mix Asset Management
|--------------------------------------------------------------------------
|
| Mix provides a clean, fluent API for defining some Webpack build steps
| for your Laravel application. By default, we are compiling the Sass
| file for the application as well as bundling up all the JS files.
|
*/


const dir = path.join(sourceRoot, 'resources/js');
const jsResources = fs.readdirSync(dir, {withFileTypes: true})
    .flatMap(entry => {
        const path = `${dir}/${entry.name}`;

        if (entry.isDirectory()) {
            return fs.readdirSync(path, {withFileTypes: true})
                .filter(child => child.isFile() && child.name.endsWith('.js'))
                .map(child => `${path}/${child.name}`);
        }

        return entry.isFile() && entry.name.endsWith('.js') ? [path] : [];
    })
    .filter(resource => resource !== `${dir}/app.js`)
    .sort();

jsResources.unshift(`${dir}/app.js`);

mix.webpackConfig({
    resolve: {
        modules: [dependencyRoot, 'node_modules'],
        fallback: {
            "querystring": require.resolve("querystring-es3"),
        }
    },
    resolveLoader: {
        modules: [dependencyRoot, 'node_modules'],
    },
})


mix.js(
    jsResources, 'js/app.js')
    .sass(path.join(sourceRoot, 'resources/sass/app.scss'), 'css');

if (mix.inProduction()) {
    mix.version();
}
