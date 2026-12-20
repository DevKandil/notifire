# Contributing

Contributions are welcome and will be fully credited.

## Things you can do

- Report bugs
- Fix bugs
- Add new features
- Add new tests
- Add documentation

## Pull Requests

- **Add tests!** - Your patch won't be accepted if it doesn't have tests.

- **Document any change in behaviour** - Make sure the README.md and any other relevant documentation are kept up-to-date.

- **Consider our release cycle** - We try to follow SemVer. Randomly breaking public APIs is not an option.

- **Create topic branches** - Don't ask us to pull from your master branch.

- **One pull request per feature** - If you want to do more than one thing, send multiple pull requests.

- **Send coherent history** - Make sure each individual commit in your pull request is meaningful. If you had to make multiple intermediate commits while developing, please squash them before submitting.

## Running Tests

Before submitting a pull request, please ensure all tests pass:

```bash
composer install
composer test
```

The tests fake the FCM API, so you don't need a Firebase project or credentials to run them.

## Security

If you discover any security related issues, please email devkandil@gmail.com instead of using the issue tracker.

## Credits

Thank you to all the people who have already contributed to Laravel FCM!