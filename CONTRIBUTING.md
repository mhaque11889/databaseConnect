# Contributing to Database Connection API

Thank you for your interest in contributing to this project!

## Getting Started

1. Fork the repository
2. Clone your fork: `git clone https://github.com/your-username/databaseConnect.git`
3. Create a feature branch: `git checkout -b feature/amazing-feature`
4. Make your changes
5. Commit your changes: `git commit -m 'Add amazing feature'`
6. Push to the branch: `git push origin feature/amazing-feature`
7. Open a Pull Request

## Development Setup

1. Copy `.env.example` to `.env`
2. Run `composer install`
3. Generate application key: `php artisan key:generate`
4. Run migrations: `php artisan migrate`
5. Start the development server: `php artisan serve`

## Code Standards

- Follow PSR-12 coding standards
- Write meaningful commit messages
- Add tests for new features
- Update documentation as needed

## Running Tests

```bash
php artisan test
```

## Pull Request Process

1. Ensure your code follows PSR-12 standards
2. Update the README.md with details of changes if applicable
3. Add tests for new functionality
4. Ensure all tests pass
5. Your PR will be reviewed by maintainers

## Reporting Issues

- Use the GitHub issue tracker
- Clearly describe the issue
- Include steps to reproduce
- Provide relevant code snippets or error messages

## Questions?

Feel free to open an issue for any questions or concerns.
