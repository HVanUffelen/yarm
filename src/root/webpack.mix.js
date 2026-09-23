const mix = require('laravel-mix');

const fs = require('fs');

mix.setPublicPath('public');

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


const dir = 'resources/js';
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
    .filter(path => path !== `${dir}/app.js`)
    .sort();

jsResources.unshift(`${dir}/app.js`);

mix.webpackConfig({
    resolve: {
        fallback: {
            "querystring": require.resolve("querystring-es3"),
        }
    }
})


mix.js(
    jsResources, 'public/js/app.js').react()
    .sass('resources/sass/app.scss', 'public/css');

if (mix.inProduction()) {
    mix.version();
}
