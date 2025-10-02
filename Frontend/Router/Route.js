export default class Route {
    constructor(url, title, pathHtml, authorize = [], pathJS = null) {
        this.url = url;
        this.title = title;
        this.pathHtml = pathHtml;
        this.authorize = authorize; // ex: ["ROLE_ADMIN"] ou ["AUTH"]
        this.pathJS = pathJS;
    }
}