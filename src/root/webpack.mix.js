const mix = require('laravel-mix');

const fs = require('fs');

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


var jsResources = ['resources/js/app.js'];

// directory path
const dir = 'resources/js/';

// list all files in the directory
const files = fs.readdirSync(dir);

if (files && files.length) {
    files.forEach(file => {

        if (file === 'app.js') return;
        const path = `${dir}${file}`;

        if (fs.lstatSync(path).isDirectory() ) {
            const subFolderfiles = fs.readdirSync(path);
            if (files && files.length) {
                subFolderfiles.forEach(subFolderFile => {
                    jsResources.push(`${path}/${subFolderFile}`);
                });
            }
        } else {
            jsResources.push(path);
        }
    });
}

mix.webpackConfig({
    resolve: {
        fallback: {
            "querystring": require.resolve("querystring-es3"),
        }
    }
})


mix.js(
    jsResources, 'public/js/app.js').react()
    .sass('resources/sass/app.scss', 'public/css')

    //.copy('node_modules/echarts-gl/dist/echarts-gl.min.js', 'public/js/echarts-gl.min.js')
    //.copy('node_modules/echarts/dist/echarts-en.js', 'public/js/echarts-en.js')
    //.copy('node_modules/echarts/map/js/world.js', 'public/js/world.js');

if (mix.inProduction()) {
    // ToDo why is the app code not minified
    mix.version();
}
