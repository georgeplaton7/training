export default class Product {
    title = "";
    price = 0;
    category = "";
    rating = 0;
    stock = 0;

    constructor(title, price, category, rating, stock) {
        this.title = title;
        this.price = price;
        this.category = category;
        this.rating = rating;
        this.stock = stock;
    }

}