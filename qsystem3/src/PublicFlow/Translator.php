<?php
declare(strict_types=1);
namespace QSystem3\PublicFlow;
final class Translator
{
    public const LANGUAGES=['en','fil','ilo'];
    private array $messages;
    public function __construct(private readonly string $language,?string $root=null){$root??=dirname(__DIR__,2).'/languages';$safe=in_array($language,self::LANGUAGES,true)?$language:'en';$this->messages=require $root.'/'.$safe.'.php';}
    public static function normalize(string $language):string{return in_array($language,self::LANGUAGES,true)?$language:'en';}
    public function get(string $key):string{return(string)($this->messages[$key]??$key);}
    public function all():array{return$this->messages;}
}
