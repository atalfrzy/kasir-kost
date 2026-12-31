<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Question\Question;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('production') || PHP_SAPI !== 'cli' || User::exists()) {
    throw new RuntimeException('Khusus server produksi baru tanpa admin.');
}
$helper = new QuestionHelper();
$input = new ArgvInput();
$output = new ConsoleOutput();
$email = $helper->ask($input, $output, new Question('Email admin: '));
if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
    throw new RuntimeException('Email tidak valid.');
}
$question = (new Question('Kata sandi admin baru (minimal 14 karakter): '))->setHidden(true)->setHiddenFallback(false);
$password = $helper->ask($input, $output, $question);
if (strlen((string) $password) < 14 || strlen($password) > 72 ||
    $password !== $helper->ask($input, $output, (new Question('Ulangi kata sandi: '))->setHidden(true)->setHiddenFallback(false))) {
    throw new RuntimeException('Periksa panjang atau kesamaan kata sandi.');
}
User::create(['name' => 'Pemilik kantin', 'email' => $email, 'password' => $password]);
$output->writeln('Admin dibuat.');
