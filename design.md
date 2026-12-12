# Web design
## index.html
- Main page for everyone
### guest view
has product search
header buttons:
- shop
- login (redirects to login.html)
- register (redirects to register.html)

### customer view
has product search + add to cart functionalities
header buttons:
- shop
- cart [number of items] (redirects to cart.html)
- my orders (redirects to orders.html)
- change password (redirects to changePassword.html)
- logout (redirects to logout.html)

### employee view
has stock editing, stock history, price history
header buttons:
- home button
- products
- logout

## login.html
- Default login screen
- has additional link "Log in as an associate" or something similar to redirect to employeeLogin.html
- Once logged in, set a js variable to show the customer new buttons on index.html
    - add to cart buttons in search
    - change password
    - logout
    - cart
    - my orders
- log out button redirects to logout.html
- create an account redirects to register.html

## employeeLogin.html
- first time login asks to reset password
- on success, redirects to index.html

## logout.html
- prompt to log out
- removes js variable that shows logged in accounts new features

## changePassword.html
- change password
- update db

## register.html
- create an account
- may have error messages like password not matching/username taken

## cart.html
- shows current cart items
- continue shopping redirects to index.html
- check out provides order number and clears cart

## orders.html
- shows current order details